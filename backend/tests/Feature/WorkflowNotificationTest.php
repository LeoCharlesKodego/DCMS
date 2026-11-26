<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentCodeComponent;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\DocumentLifecycleService;
use App\Services\DocumentWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Local in-app workflow notifications, addressed by permission and scope (D-041, D-042). */
class WorkflowNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(AuthenticateSession::class);
    }

    public function test_submission_notifies_only_the_owning_division_head(): void
    {
        $fixture = $this->fixture();

        app(DocumentWorkflowService::class)->begin($fixture['version'], $fixture['document'], $fixture['owner']);

        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['divisionHead']));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['outsideDivisionHead']));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['kmt']));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['mcc']));
        $this->assertSame(1, $this->notificationsFor($fixture));
    }

    public function test_each_forward_notifies_only_the_next_steps_permission_holders(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $workflow->begin($fixture['version'], $fixture['document'], $fixture['owner']);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['divisionHead'], 'reviewed');

        // KMT format reviewers only: both KMT accounts, not the MCC, owner, or another division.
        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['kmt'], 'awaiting KMT: Format Review'));
        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['secondKmt'], 'awaiting KMT: Format Review'));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['mcc'], 'awaiting KMT: Format Review'));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['owner'], 'awaiting KMT: Format Review'));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['outsideDivisionHead']));

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified', 'Checks resolved.');

        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['mcc'], 'awaiting MCC: Approval'));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['owner'], 'awaiting MCC: Approval'));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['kmt'], 'awaiting MCC: Approval'));

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');

        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['kmt'], 'awaiting KMT: Registration and Archiving'));
        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['secondKmt'], 'awaiting KMT: Registration and Archiving'));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['owner'], 'awaiting KMT: Registration and Archiving'));
        // A KMT account with format-review authority only is not a registration recipient.
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['formatReviewer'], 'awaiting KMT: Registration and Archiving'));
    }

    public function test_a_return_notifies_only_the_owner_with_step_actor_time_and_comment(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $workflow->begin($fixture['version'], $fixture['document'], $fixture['owner']);

        $workflow->recordDecision(
            $fixture['version']->fresh(),
            $fixture['divisionHead'],
            'returned_for_revision',
            'Please correct section 2 before resubmission.',
        );

        $ownerNotifications = UserNotification::query()
            ->where('user_id', $fixture['owner']->id)
            ->where('event_type', 'workflow.returned_for_revision')
            ->get();
        $this->assertCount(1, $ownerNotifications);

        $notification = $ownerNotifications->first();
        $this->assertStringContainsString('Division: Review', $notification->body);
        $this->assertStringContainsString($fixture['divisionHead']->name, $notification->body);
        $this->assertStringContainsString('pass 1', $notification->body);
        $this->assertStringContainsString('Please correct section 2 before resubmission.', $notification->body);
        $this->assertNotNull($notification->created_at);

        // The return comment goes to the owner only.
        $this->assertSame(0, UserNotification::query()->where('user_id', '<>', $fixture['owner']->id)
            ->where('body', 'like', '%Please correct section 2 before resubmission.%')->count());
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['divisionHead'], 'Returned for revision'));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['kmt']));
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['mcc']));
    }

    public function test_resubmission_notifies_again_for_the_new_pass_but_a_repeat_does_not(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $workflow->begin($fixture['version'], $fixture['document'], $fixture['owner']);
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['divisionHead'], 'returned_for_revision', 'First pass return.');
        $workflow->begin($fixture['version']->fresh(), $fixture['document'], $fixture['owner']);

        $divisionHeadNotifications = UserNotification::query()
            ->where('user_id', $fixture['divisionHead']->id)
            ->where('event_type', 'workflow.step_ready')
            ->get();
        $this->assertCount(2, $divisionHeadNotifications);
        $this->assertTrue($divisionHeadNotifications->contains(fn ($item) => str_contains($item->body, 'pass 1')));
        $this->assertTrue($divisionHeadNotifications->contains(fn ($item) => str_contains($item->body, 'pass 2')));

        // A repeated identical forward is refused and adds no notification.
        $this->actingAs($fixture['divisionHead'])
            ->postJson("/api/documents/{$fixture['document']->id}/versions/{$fixture['version']->id}/workflow-decisions", ['decision_type' => 'reviewed'])
            ->assertCreated();
        $this->actingAs($fixture['divisionHead'])
            ->postJson("/api/documents/{$fixture['document']->id}/versions/{$fixture['version']->id}/workflow-decisions", ['decision_type' => 'reviewed'])
            ->assertStatus(422);

        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['kmt'], 'awaiting KMT: Format Review'));
        $this->assertSame(1, $this->notificationsFor($fixture, $fixture['secondKmt'], 'awaiting KMT: Format Review'));
    }

    public function test_a_rolled_back_workflow_action_leaves_no_notification(): void
    {
        $fixture = $this->fixture();
        $fixture['version']->update([
            'status' => 'submitted',
            'workflow_step' => DocumentWorkflowService::STEP_DIVISION_HEAD,
            'workflow_pass_no' => 1,
        ]);

        try {
            DB::transaction(function () use ($fixture): void {
                app(DocumentWorkflowService::class)->recordDecision(
                    $fixture['version'],
                    $fixture['divisionHead'],
                    'reviewed',
                    'This action will roll back.',
                );

                throw new \RuntimeException('Force the transaction to roll back.');
            });
            $this->fail('The transaction must roll back.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Force the transaction to roll back.', $exception->getMessage());
        }

        $this->assertSame(0, UserNotification::query()->count());
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $fixture['version']->fresh()->workflow_step);
    }

    public function test_registration_notifies_only_the_owner(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $workflow->begin($fixture['version'], $fixture['document'], $fixture['owner']);
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified', 'Checks resolved.');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');
        UserNotification::query()->delete();

        app(DocumentLifecycleService::class)->act($fixture['version']->fresh(), $fixture['kmt'], 'register', [
            'effective_date' => now()->toDateString(),
            'retention_years' => 7,
        ]);

        $ownerNotifications = UserNotification::query()->where('event_type', 'workflow.registered')->get();
        $this->assertCount(1, $ownerNotifications);
        $this->assertSame($fixture['owner']->id, $ownerNotifications->first()->user_id);
        $this->assertStringContainsString('Rev 1.0', $ownerNotifications->first()->body);
        $this->assertStringNotContainsString('Checks resolved.', $ownerNotifications->first()->body);
    }

    public function test_a_step_with_no_eligible_account_records_an_audit_event_and_visible_warning(): void
    {
        $fixture = $this->fixture();
        // Nobody holds registration authority, so MCC approval would otherwise stall silently.
        $permissionId = Permission::query()->where('code', 'document.release.registered')->value('id');
        DB::table('role_permissions')->where('permission_id', $permissionId)->delete();

        $workflow = app(DocumentWorkflowService::class);
        $workflow->begin($fixture['version'], $fixture['document'], $fixture['owner']);
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified', 'Checks resolved.');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');

        $document = $fixture['document']->fresh();
        $this->assertStringContainsString('KMT: Registration and Archiving', (string) $document->workflow_warning);
        $this->assertDatabaseHas('audit_events', [
            'document_id' => $document->id,
            'event_type' => 'workflow.no_recipient',
            'actor_user_id' => $fixture['mcc']->id,
        ]);

        $this->actingAs($fixture['owner'])->getJson('/api/documents')
            ->assertOk()
            ->assertJsonPath('data.0.workflow_warning', $document->workflow_warning);
        $this->assertSame(0, $this->notificationsFor($fixture, $fixture['kmt'], 'awaiting KMT: Registration and Archiving'));
    }

    private function notificationsFor(array $fixture, ?User $user = null, ?string $titleContains = null): int
    {
        $query = UserNotification::query()->where('target_type', 'document_version')->where('target_id', $fixture['version']->id);
        if ($user !== null) {
            $query->where('user_id', $user->id);
        }
        if ($titleContains !== null) {
            $query->where('title', 'like', '%'.$titleContains.'%');
        }

        return $query->count();
    }

    /** @return array<string, mixed> */
    private function fixture(): array
    {
        $owner = $this->user('notify-owner@example.test');
        $divisionHead = $this->user('notify-division-head@example.test');
        $outsideDivisionHead = $this->user('notify-outside-head@example.test');
        $kmt = $this->user('notify-kmt@example.test');
        $secondKmt = $this->user('notify-second-kmt@example.test');
        $formatReviewer = $this->user('notify-format-reviewer@example.test');
        $mcc = $this->user('notify-mcc@example.test');
        $unit = OrganizationalUnit::query()->create(['name' => 'Notify Division', 'unit_type' => 'division', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::query()->create(['name' => 'Notify Other Division', 'unit_type' => 'division', 'is_active' => true]);
        $documentType = DocumentType::query()->create(['code' => 'PROC', 'name' => 'Procedure', 'is_active' => true]);

        $document = Document::query()->create([
            'document_type_id' => $documentType->id,
            'owner_user_id' => $owner->id,
            'owning_unit_id' => $unit->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Notification procedure',
            'current_revision_label' => null,
            'status' => 'code_assigned',
        ]);
        $service = $this->codeComponent('service', 'SRV');
        $section = $this->codeComponent('section_unit', 'SEC', $service->id);
        $type = $this->codeComponent('document_type', 'PROC');
        $document->masterCodeRegisterEntry()->create([
            'service_component_id' => $service->id,
            'section_component_id' => $section->id,
            'document_type_component_id' => $type->id,
            'code_prefix' => 'ONP-SRV-SEC-PROC',
            'sequence_number' => 1,
            'base_code' => 'ONP-SRV-SEC-PROC-001',
            'requested_by_user_id' => $owner->id,
            'assigned_by_user_id' => $owner->id,
            'requested_at' => now(),
            'assigned_at' => now(),
        ]);

        $this->role('DIVISION_HEAD', 'Division Head', $divisionHead, $unit->id, [
            'document.review.division_head' => 'organizational_unit',
            'document.registry.view' => 'organizational_unit',
        ]);
        $this->role('DIVISION_HEAD_OTHER', 'Other Division Head', $outsideDivisionHead, $otherUnit->id, [
            'document.review.division_head' => 'organizational_unit',
            'document.registry.view' => 'organizational_unit',
        ]);
        $this->role('KMT', 'Knowledge Management Team', $kmt, null, [
            'document.submission.verify' => 'institution',
            'document.release.registered' => 'institution',
            'document.registry.view' => 'institution',
        ]);
        $this->role('KMT_SECOND', 'Second KMT', $secondKmt, null, [
            'document.submission.verify' => 'institution',
            'document.release.registered' => 'institution',
            'document.registry.view' => 'institution',
        ]);
        $this->role('KMT_FORMAT', 'KMT Format Reviewer', $formatReviewer, null, [
            'document.submission.verify' => 'institution',
            'document.registry.view' => 'institution',
        ]);
        $this->role('MCC', 'Medical Center Chief', $mcc, null, [
            'document.master_copy.approve.manual_sop_guideline' => 'institution',
            'document.registry.view' => 'institution',
        ]);
        $this->role('PROCESS_OWNER', 'Process Owner', $owner, $unit->id, [
            'document.create_revise' => 'organizational_unit',
            'document.registry.view' => 'organizational_unit',
        ]);

        $version = $document->versions()->create([
            'sequence_no' => 1,
            'status' => 'draft',
            'workflow_pass_no' => 0,
            'created_by_user_id' => $owner->id,
        ]);

        return [
            'owner' => $owner,
            'divisionHead' => $divisionHead,
            'outsideDivisionHead' => $outsideDivisionHead,
            'kmt' => $kmt,
            'secondKmt' => $secondKmt,
            'formatReviewer' => $formatReviewer,
            'mcc' => $mcc,
            'unit' => $unit,
            'document' => $document,
            'version' => $version,
        ];
    }

    private function user(string $email): User
    {
        return User::query()->create(['name' => $email, 'email' => $email, 'password' => 'password', 'is_active' => true]);
    }

    private function codeComponent(string $type, string $code, ?int $parentId = null): DocumentCodeComponent
    {
        return DocumentCodeComponent::query()->create([
            'source_key' => $type.'-'.$code,
            'parent_service_id' => $parentId,
            'component_type' => $type,
            'code' => $code,
            'name' => $code,
            'source_group' => 'Notification fixture',
            'is_conflicted' => false,
            'is_active' => true,
        ]);
    }

    /** @param array<string, string> $grants */
    private function role(string $code, string $name, User $user, ?int $unitId, array $grants): Role
    {
        $role = Role::query()->create(['code' => $code, 'name' => $name, 'is_active' => true]);
        foreach ($grants as $permissionCode => $scopeType) {
            $permission = Permission::query()->firstOrCreate(
                ['code' => $permissionCode],
                ['description' => $permissionCode.' test permission.'],
            );
            $role->permissions()->attach($permission->id, ['scope_type' => $scopeType]);
        }
        $user->roleAssignments()->create([
            'role_id' => $role->id,
            'organizational_unit_id' => $unitId,
            'work_scope' => 'Workflow notification test',
            'valid_from' => now()->toDateString(),
        ]);

        return $role;
    }
}
