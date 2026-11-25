<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentCodeComponent;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\DocumentWorkflowDecision;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentLifecycleService;
use App\Services\DocumentWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * The single fixed ONP workflow: Process Owner submits, owning Division Head
 * reviews, KMT verifies, MCC approves, KMT confirms the effective date and
 * releases. It applies to every document type.
 */
class FixedDocumentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(AuthenticateSession::class);
    }

    public function test_the_division_head_then_kmt_then_mcc_are_required_in_order_and_approval_stays_separate_from_release(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $version = $fixture['version'];

        $state = $workflow->stateFor($version, $fixture['divisionHead']);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $state['step']);
        $this->assertSame(2, $state['step_no']);
        $this->assertTrue($state['can_decide']);
        $this->assertSame(['reviewed', 'returned_for_revision'], $state['decisions']);

        $workflow->recordDecision($version, $fixture['divisionHead'], 'reviewed', 'Content checked.');

        $this->assertSame('in_review', $version->fresh()->status);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_VERIFICATION, $version->fresh()->workflow_step);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'version.reviewed', 'actor_user_id' => $fixture['divisionHead']->id]);

        $workflow->recordDecision($version->fresh(), $fixture['kmt'], 'verified', 'Corrected file checked.');

        $this->assertSame('ready_for_approval', $version->fresh()->status);
        $this->assertSame(DocumentWorkflowService::STEP_MCC_APPROVAL, $version->fresh()->workflow_step);

        $workflow->recordDecision($version->fresh(), $fixture['mcc'], 'approved');

        $this->assertSame('approved', $version->fresh()->status);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_RELEASE, $version->fresh()->workflow_step);
        $this->assertNotSame('released', $version->fresh()->status);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'workflow.approved', 'actor_user_id' => $fixture['mcc']->id]);

        $releaseState = $workflow->stateFor($version->fresh(), $fixture['kmt']);
        $this->assertSame(5, $releaseState['step_no']);
        $this->assertFalse($releaseState['can_decide']);
        $this->assertSame([], $releaseState['decisions']);
    }

    public function test_a_division_head_from_another_unit_cannot_decide_the_owning_units_document(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['outsideDivisionHead'])
            ->postJson("/api/documents/{$fixture['document']->id}/versions/{$fixture['version']->id}/workflow-decisions", [
                'decision_type' => 'reviewed',
            ])
            ->assertForbidden();

        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $fixture['version']->fresh()->workflow_step);
        $this->assertDatabaseCount('document_workflow_decisions', 0);
    }

    public function test_a_division_head_return_needs_a_reason_and_sends_the_version_back_to_its_owner(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        try {
            $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'returned_for_revision');
            $this->fail('A return without a reason must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('comment', $exception->errors());
        }

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'returned_for_revision', 'Please correct section 2.');

        $returned = $fixture['version']->fresh();
        $this->assertSame('returned_for_revision', $returned->status);
        $this->assertNull($returned->workflow_step);
        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'version.returned_for_revision',
            'actor_user_id' => $fixture['divisionHead']->id,
        ]);

        $workflow->begin($returned, $fixture['document'], $fixture['owner']);

        $this->assertSame(2, $fixture['version']->fresh()->workflow_pass_no);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $fixture['version']->fresh()->workflow_step);
        // The handler who returned the previous pass reviews the next one.
        $this->assertTrue($workflow->stateFor($fixture['version']->fresh(), $fixture['divisionHead'])['can_decide']);
    }

    public function test_one_account_cannot_decide_two_steps_of_the_same_pass(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $fixture['kmt']->roleAssignments()->create([
            'role_id' => $fixture['divisionHeadRole']->id,
            'organizational_unit_id' => $fixture['unit']->id,
            'work_scope' => 'Also the owning Division Head',
            'valid_from' => now()->toDateString(),
        ]);

        $workflow->recordDecision($fixture['version'], $fixture['kmt'], 'reviewed');

        try {
            $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified');
            $this->fail('One account must not decide two steps of the same pass.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_a_wrong_role_cannot_decide_step_three_step_four_or_release(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $lifecycle = app(DocumentLifecycleService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');

        // Step 3 is KMT submission verification, not MCC approval authority.
        $this->decide($fixture['mcc'], $fixture['document'], $fixture['version']->fresh(), 'verified')->assertForbidden();
        $this->assertSame(DocumentWorkflowService::STEP_KMT_VERIFICATION, $fixture['version']->fresh()->workflow_step);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified');

        // Step 4 is the MCC final approval, so another KMT account cannot decide it.
        $this->decide($fixture['secondKmt'], $fixture['document'], $fixture['version']->fresh(), 'approved')->assertForbidden();
        $this->assertSame(DocumentWorkflowService::STEP_MCC_APPROVAL, $fixture['version']->fresh()->workflow_step);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');

        // Step 5 release needs KMT release authority; the Division Head only reviews.
        $today = now()->toDateString();
        $lifecycle->act($fixture['version']->fresh(), $fixture['owner'], 'propose_effective_date', null, $today);
        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'confirm_effective_date', null, $today);

        try {
            $lifecycle->act($fixture['version']->fresh(), $fixture['divisionHead'], 'release');
            $this->fail('A Division Head must not release a document.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('approved', $fixture['version']->fresh()->status);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_RELEASE, $fixture['version']->fresh()->workflow_step);
    }

    public function test_decisions_are_refused_out_of_order(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        // Step 2 is a Division Head review, so KMT verification cannot be recorded yet.
        $this->decide($fixture['kmt'], $fixture['document'], $fixture['version'], 'verified')->assertStatus(422);
        $this->assertDatabaseCount('document_workflow_decisions', 0);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');

        // Step 3 is KMT verification, so MCC approval cannot be recorded yet.
        $this->decide($fixture['mcc'], $fixture['document'], $fixture['version']->fresh(), 'approved')->assertStatus(422);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_VERIFICATION, $fixture['version']->fresh()->workflow_step);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');

        // Step 5 is release; it is recorded by the release action, not by a decision.
        $this->decide($fixture['kmt'], $fixture['document'], $fixture['version']->fresh(), 'approved')->assertStatus(409);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_RELEASE, $fixture['version']->fresh()->workflow_step);
    }

    public function test_a_return_from_step_three_and_a_rejection_at_step_four_restart_at_step_one_and_repeat_the_division_head_review(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'returned_for_revision', 'Correct the document header.');

        $returned = $fixture['version']->fresh();
        $this->assertSame('returned_for_revision', $returned->status);
        $this->assertNull($returned->workflow_step);

        // Step 1 again: the owner resubmits and pass 2 opens at step 2.
        $workflow->begin($returned, $fixture['document'], $fixture['owner']);
        $secondPass = $fixture['version']->fresh();
        $this->assertSame(2, $secondPass->workflow_pass_no);
        $this->assertSame('submitted', $secondPass->status);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $secondPass->workflow_step);

        // Step 2 is not skipped: KMT still cannot verify before the Division Head reviews again.
        $this->decide($fixture['kmt'], $fixture['document'], $secondPass, 'verified')->assertStatus(422);

        $workflow->recordDecision($secondPass, $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified');

        // Step 4 rejection is its own decision value and also starts a new pass at step 1.
        $this->decide($fixture['mcc'], $fixture['document'], $fixture['version']->fresh(), 'rejected')->assertStatus(422);
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'rejected', 'Superseded by the new institutional policy.');

        $rejected = $fixture['version']->fresh();
        $this->assertSame('returned_for_revision', $rejected->status);
        $this->assertNull($rejected->workflow_step);
        $this->assertDatabaseHas('document_workflow_decisions', [
            'document_version_id' => $rejected->id,
            'step_key' => DocumentWorkflowService::STEP_MCC_APPROVAL,
            'pass_no' => 2,
            'decision_type' => 'rejected',
            'actor_user_id' => $fixture['mcc']->id,
        ]);
        $this->assertDatabaseHas('document_workflow_decisions', [
            'document_version_id' => $rejected->id,
            'step_key' => DocumentWorkflowService::STEP_KMT_VERIFICATION,
            'pass_no' => 1,
            'decision_type' => 'returned_for_revision',
        ]);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'version.rejected', 'actor_user_id' => $fixture['mcc']->id]);

        $workflow->begin($rejected, $fixture['document'], $fixture['owner']);
        $this->assertSame(3, $fixture['version']->fresh()->workflow_pass_no);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $fixture['version']->fresh()->workflow_step);
    }

    public function test_no_official_version_number_is_recorded_before_step_five(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $lifecycle = app(DocumentLifecycleService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $this->assertNull($fixture['version']->fresh()->version_code);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified');
        $this->assertNull($fixture['version']->fresh()->version_code);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');
        $this->assertNull($fixture['version']->fresh()->version_code);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_RELEASE, $fixture['version']->fresh()->workflow_step);

        $today = now()->toDateString();
        $lifecycle->act($fixture['version']->fresh(), $fixture['owner'], 'propose_effective_date', null, $today);
        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'confirm_effective_date', null, $today);
        $this->assertNull($fixture['version']->fresh()->version_code);

        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'release');

        $this->assertSame('ONP-SRV-SEC-PROC-001 Rev 1.0', $fixture['version']->fresh()->version_code);
    }

    public function test_kmt_may_verify_and_release_the_same_document_and_release_clears_the_workflow_step(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $lifecycle = app(DocumentLifecycleService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');

        $today = now()->toDateString();
        $lifecycle->act($fixture['version']->fresh(), $fixture['owner'], 'propose_effective_date', null, $today);
        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'confirm_effective_date', null, $today);

        // The KMT account that verified may also release; there is no separation setting.
        $this->assertContains('release', $lifecycle->availableActions($fixture['version']->fresh(), $fixture['kmt']));

        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'release');

        $released = $fixture['version']->fresh();
        $this->assertSame('released', $released->status);
        $this->assertNull($released->workflow_step);
        $this->assertDatabaseHas('document_workflow_decisions', [
            'document_version_id' => $released->id,
            'step_key' => DocumentWorkflowService::STEP_KMT_RELEASE,
            'actor_user_id' => $fixture['kmt']->id,
            'decision_type' => 'released',
        ]);
    }

    public function test_the_same_workflow_applies_to_every_document_type_including_forms(): void
    {
        $fixture = $this->fixture('FORM');

        app(DocumentWorkflowService::class)->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');

        $this->assertSame(DocumentWorkflowService::STEP_KMT_VERIFICATION, $fixture['version']->fresh()->workflow_step);
    }

    public function test_the_decision_endpoint_requires_authentication(): void
    {
        $this->postJson('/api/documents/1/versions/1/workflow-decisions', ['decision_type' => 'reviewed'])
            ->assertUnauthorized();
    }

    /** @return array<string, mixed> */
    private function fixture(string $documentTypeCode = 'PROC'): array
    {
        $owner = $this->user('owner@example.test');
        $divisionHead = $this->user('division-head@example.test');
        $outsideDivisionHead = $this->user('outside-division-head@example.test');
        $kmt = $this->user('kmt@example.test');
        $mcc = $this->user('mcc@example.test');
        $unit = OrganizationalUnit::query()->create(['name' => 'Owning Division', 'unit_type' => 'division', 'is_active' => true]);
        $otherUnit = OrganizationalUnit::query()->create(['name' => 'Other Division', 'unit_type' => 'division', 'is_active' => true]);
        $documentType = DocumentType::query()->create(['code' => $documentTypeCode, 'name' => 'Test type', 'is_active' => true]);

        $document = Document::query()->create([
            'document_type_id' => $documentType->id,
            'owner_user_id' => $owner->id,
            'owning_unit_id' => $unit->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Fixed workflow document',
            'current_revision_label' => '1.0',
            'status' => 'under_revision',
        ]);
        $serviceComponent = $this->codeComponent('service', 'SRV');
        $sectionComponent = $this->codeComponent('section_unit', 'SEC', $serviceComponent->id);
        $component = $this->codeComponent('document_type', $documentTypeCode);
        $document->masterCodeRegisterEntry()->create([
            'service_component_id' => $serviceComponent->id,
            'section_component_id' => $sectionComponent->id,
            'document_type_component_id' => $component->id,
            'code_prefix' => 'ONP-SRV-SEC-'.$documentTypeCode,
            'sequence_number' => 1,
            'base_code' => 'ONP-SRV-SEC-'.$documentTypeCode.'-001',
            'requested_by_user_id' => $owner->id,
            'assigned_by_user_id' => $owner->id,
            'requested_at' => now(),
            'assigned_at' => now(),
        ]);

        $divisionHeadRole = $this->role('DIVISION_HEAD', 'Division Head', $divisionHead, $unit->id, [
            'document.review.division_head' => 'organizational_unit',
            'document.registry.view' => 'organizational_unit',
        ]);
        $outsideDivisionHead->roleAssignments()->create([
            'role_id' => $divisionHeadRole->id,
            'organizational_unit_id' => $otherUnit->id,
            'work_scope' => 'Other division',
            'valid_from' => now()->toDateString(),
        ]);
        $kmtRole = $this->role('KMT', 'Knowledge Management Team', $kmt, null, [
            'document.submission.verify' => 'institution',
            'document.release.registered' => 'institution',
            'document.registry.view' => 'institution',
        ]);
        $secondKmt = $this->user('second-kmt@example.test');
        $secondKmt->roleAssignments()->create([
            'role_id' => $kmtRole->id,
            'organizational_unit_id' => null,
            'work_scope' => 'Second KMT account',
            'valid_from' => now()->toDateString(),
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
            'revision_label' => '1.0',
            'status' => 'submitted',
            'workflow_step' => DocumentWorkflowService::STEP_DIVISION_HEAD,
            'workflow_pass_no' => 1,
            'created_by_user_id' => $owner->id,
        ]);

        return [
            'owner' => $owner,
            'divisionHead' => $divisionHead,
            'divisionHeadRole' => $divisionHeadRole,
            'outsideDivisionHead' => $outsideDivisionHead,
            'kmt' => $kmt,
            'kmtRole' => $kmtRole,
            'secondKmt' => $secondKmt,
            'mcc' => $mcc,
            'unit' => $unit,
            'document' => $document,
            'version' => $version,
        ];
    }

    private function decide(User $actor, Document $document, DocumentVersion $version, string $decisionType, ?string $comment = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($actor)->postJson(
            "/api/documents/{$document->id}/versions/{$version->id}/workflow-decisions",
            array_filter(['decision_type' => $decisionType, 'comment' => $comment]),
        );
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
            'source_group' => 'Test fixture',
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
            'work_scope' => 'Fixed workflow test scope',
            'valid_from' => now()->toDateString(),
        ]);

        return $role;
    }
}
