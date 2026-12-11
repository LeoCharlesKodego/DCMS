<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentCodeComponent;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\Institution;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentLifecycleService;
use App\Services\DocumentWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * The single fixed ONP workflow: Process Owner submits, owning Division Head
 * reviews, KMT verifies formats, MCC approves, and KMT registers and archives.
 * Rev/version assignment happens only at registration (D-041, D-042).
 */
class FixedDocumentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(AuthenticateSession::class);
    }

    public function test_the_fixed_steps_are_required_in_order_and_approval_stays_separate_from_registration(): void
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
        $this->assertSame(DocumentWorkflowService::STEP_KMT_REGISTRATION, $version->fresh()->workflow_step);
        $this->assertNotSame('released', $version->fresh()->status);
        $this->assertNull($version->fresh()->revision_label);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'workflow.approved', 'actor_user_id' => $fixture['mcc']->id]);

        $registrationState = $workflow->stateFor($version->fresh(), $fixture['kmt']);
        $this->assertSame(5, $registrationState['step_no']);
        $this->assertFalse($registrationState['can_decide']);
        $this->assertSame([], $registrationState['decisions']);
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

    public function test_a_division_head_return_needs_a_reason(): void
    {
        $fixture = $this->fixture();

        try {
            app(DocumentWorkflowService::class)->recordDecision($fixture['version'], $fixture['divisionHead'], 'returned_for_revision');
            $this->fail('A return without a reason must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('comment', $exception->errors());
        }

        $this->assertSame('submitted', $fixture['version']->fresh()->status);
    }

    public function test_a_division_return_restarts_at_step_two_and_cannot_skip_to_mcc(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'returned_for_revision', 'Fix the scope section.');

        $this->assertReturnedToOwner($fixture['version'], $fixture['document']);
        $this->assertReturnHistoryContains($fixture['version'], 'Fix the scope section.', DocumentWorkflowService::STEP_DIVISION_HEAD, 1);

        $workflow->begin($fixture['version']->fresh(), $fixture['document'], $fixture['owner']);
        $this->assertResubmissionStartsAtStepTwo($fixture);
        $this->assertDirectToMccIsRefused($fixture);
    }

    public function test_a_kmt_format_return_restarts_at_step_two_and_cannot_skip_to_mcc(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'returned_for_revision', 'Correct the document header.');

        $this->assertReturnedToOwner($fixture['version'], $fixture['document']);
        $this->assertReturnHistoryContains($fixture['version'], 'Correct the document header.', DocumentWorkflowService::STEP_KMT_VERIFICATION, 1);

        $workflow->begin($fixture['version']->fresh(), $fixture['document'], $fixture['owner']);
        $this->assertResubmissionStartsAtStepTwo($fixture);
        $this->assertDirectToMccIsRefused($fixture);
    }

    public function test_an_mcc_return_restarts_at_step_two_and_cannot_skip_to_mcc(): void
    {
        $this->assertMccReturnRestartsAtStepTwo('returned_for_revision');
    }

    public function test_an_mcc_rejection_restarts_at_step_two_and_cannot_skip_to_mcc(): void
    {
        $this->assertMccReturnRestartsAtStepTwo('rejected');
    }

    private function assertMccReturnRestartsAtStepTwo(string $decision): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified', 'Checks resolved.');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], $decision, 'MCC '.$decision.' reason.');

        $returned = $fixture['version']->fresh();
        $this->assertSame('returned_for_revision', $returned->status);
        $this->assertNull($returned->workflow_step);
        $this->assertDatabaseHas('document_workflow_decisions', [
            'document_version_id' => $returned->id,
            'step_key' => DocumentWorkflowService::STEP_MCC_APPROVAL,
            'pass_no' => 1,
            'decision_type' => $decision,
        ]);

        $workflow->begin($returned, $fixture['document'], $fixture['owner']);
        $this->assertResubmissionStartsAtStepTwo($fixture);
        $this->assertDirectToMccIsRefused($fixture);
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

    public function test_a_wrong_role_cannot_decide_step_three_step_four_or_register(): void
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

        // Step 5 registration needs KMT registration authority; the Division Head only reviews.
        try {
            $lifecycle->act($fixture['version']->fresh(), $fixture['divisionHead'], 'register', $this->registrationInput());
            $this->fail('A Division Head must not register a document.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame('approved', $fixture['version']->fresh()->status);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_REGISTRATION, $fixture['version']->fresh()->workflow_step);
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

        // Step 5 is registration; it is recorded by the register action, not by a decision.
        $this->decide($fixture['kmt'], $fixture['document'], $fixture['version']->fresh(), 'approved')->assertStatus(409);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_REGISTRATION, $fixture['version']->fresh()->workflow_step);
    }

    public function test_registration_cannot_skip_the_mcc_approval_step(): void
    {
        $fixture = $this->fixture();

        try {
            app(DocumentLifecycleService::class)->act($fixture['version'], $fixture['kmt'], 'register', $this->registrationInput());
            $this->fail('Registration from step 2 must be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('action', $exception->errors());
        }

        $this->assertSame('submitted', $fixture['version']->fresh()->status);
        $this->assertNull($fixture['version']->fresh()->revision_label);
    }

    public function test_no_rev_label_or_version_code_exists_before_registration(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $this->assertNull($fixture['version']->fresh()->revision_label);
        $this->assertNull($fixture['version']->fresh()->version_code);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified');
        $this->assertNull($fixture['version']->fresh()->revision_label);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');
        $this->assertNull($fixture['version']->fresh()->revision_label);
        $this->assertNull($fixture['version']->fresh()->version_code);
        $this->assertNull($fixture['document']->fresh()->current_revision_label);
        $this->assertNull($fixture['document']->fresh()->registered_at);
    }

    public function test_first_registration_assigns_rev_one_zero_and_records_the_registration_identity(): void
    {
        $fixture = $this->approvedFixture();
        $version = app(DocumentLifecycleService::class)->act($fixture['version']->fresh(), $fixture['kmt'], 'register', [
            'effective_date' => '2026-12-01',
            'retention_years' => 7,
            'next_review_date' => '2029-12-01',
        ]);

        $this->assertSame('released', $version->status);
        $this->assertSame('1.0', $version->revision_label);
        $this->assertSame('ONP-SRV-SEC-PROC-001 Rev 1.0', $version->version_code);
        $this->assertNull($version->workflow_step);
        $this->assertSame('2026-12-01', $version->effective_date->format('Y-m-d'));
        $this->assertSame('2029-12-01', $version->next_review_date->format('Y-m-d'));

        $document = $fixture['document']->fresh();
        $this->assertSame('active', $document->status);
        $this->assertSame('1.0', $document->current_revision_label);
        $this->assertSame(7, $document->retention_years);
        $this->assertSame('2026-12-01', $document->effective_date->format('Y-m-d'));
        $this->assertSame($fixture['kmt']->id, $document->registered_by_user_id);
        $this->assertNotNull($document->registered_at);
        $this->assertDatabaseHas('document_workflow_decisions', [
            'document_version_id' => $version->id,
            'step_key' => DocumentWorkflowService::STEP_KMT_REGISTRATION,
            'decision_type' => 'registered',
            'actor_user_id' => $fixture['kmt']->id,
        ]);
    }

    public function test_registration_records_every_document_control_register_field(): void
    {
        $fixture = $this->approvedFixture();
        $version = app(DocumentLifecycleService::class)->act($fixture['version']->fresh(), $fixture['kmt'], 'register', [
            'effective_date' => '2026-11-30',
            'retention_years' => 5,
            'next_review_date' => '2029-11-30',
        ]);

        $document = $fixture['document']->fresh()->load(['masterCodeRegisterEntry', 'documentType', 'owningUnit', 'registeredBy']);
        // The Document Control Register row is assembled from these stored values:
        // code and version, title, type, origination, effectivity, registered date,
        // retention, remarks, and the registering KMT.
        $this->assertSame('ONP-SRV-SEC-PROC-001 Rev 1.0', $version->version_code);
        $this->assertSame($fixture['document']->title, $document->title);
        $this->assertSame('Test type', $document->documentType->name);
        $this->assertSame($fixture['unit']->name, $document->owningUnit->name);
        $this->assertSame('2026-11-30', $document->effective_date->format('Y-m-d'));
        $this->assertSame('2029-11-30', $document->next_review_date->format('Y-m-d'));
        $this->assertSame(5, $document->retention_years);
        $this->assertSame($fixture['kmt']->name, $document->registeredBy->name);
        $this->assertSame('ONP-SRV-SEC-PROC-001', $document->masterCodeRegisterEntry->base_code);
    }

    public function test_registration_defaults_the_effective_date_and_next_review_date(): void
    {
        $fixture = $this->approvedFixture();
        $version = app(DocumentLifecycleService::class)->act($fixture['version']->fresh(), $fixture['kmt'], 'register', [
            'retention_years' => 3,
        ]);

        $today = now()->toDateString();
        $this->assertSame($today, $version->effective_date->format('Y-m-d'));
        $this->assertSame(now()->addYears(3)->toDateString(), $version->next_review_date->format('Y-m-d'));
    }

    public function test_registration_requires_retention_years(): void
    {
        $fixture = $this->approvedFixture();

        try {
            app(DocumentLifecycleService::class)->act($fixture['version']->fresh(), $fixture['kmt'], 'register', []);
            $this->fail('Registration without retention years must be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('retention_years', $exception->errors());
        }

        $this->assertSame('approved', $fixture['version']->fresh()->status);
    }

    public function test_a_revision_registration_uses_the_latest_released_label_and_kmt_revision_kind(): void
    {
        $fixture = $this->approvedFixture();
        $lifecycle = app(DocumentLifecycleService::class);
        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'register', ['retention_years' => 7]);

        $minor = $this->newApprovedVersion($fixture['document'], 2);
        $registered = $lifecycle->act($minor, $fixture['kmt'], 'register', ['retention_years' => 7, 'revision_kind' => 'minor']);
        $this->assertSame('1.1', $registered->revision_label);

        $major = $this->newApprovedVersion($fixture['document'], 3);
        $registered = $lifecycle->act($major, $fixture['kmt'], 'register', ['retention_years' => 7, 'revision_kind' => 'major']);
        $this->assertSame('2.0', $registered->revision_label);
        $this->assertSame('ONP-SRV-SEC-PROC-001 Rev 2.0', $registered->version_code);
        $this->assertSame('2.0', $fixture['document']->fresh()->current_revision_label);
    }

    public function test_a_revision_registration_requires_a_revision_kind_when_the_prior_label_is_parseable(): void
    {
        $fixture = $this->approvedFixture();
        $lifecycle = app(DocumentLifecycleService::class);
        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'register', ['retention_years' => 7]);

        $next = $this->newApprovedVersion($fixture['document'], 2);

        try {
            $lifecycle->act($next, $fixture['kmt'], 'register', ['retention_years' => 7]);
            $this->fail('A revision registration must require a revision kind.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('revision_kind', $exception->errors());
        }

        $this->assertNull($next->fresh()->revision_label);
        $this->assertSame('approved', $next->fresh()->status);
    }

    public function test_an_unparseable_prior_label_requires_kmt_to_supply_the_new_label(): void
    {
        $fixture = $this->approvedFixture();
        $lifecycle = app(DocumentLifecycleService::class);
        $first = $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'register', ['retention_years' => 7]);
        DocumentVersion::query()->whereKey($first->id)->update(['revision_label' => 'Rev 0']);

        $next = $this->newApprovedVersion($fixture['document'], 2);

        try {
            $lifecycle->act($next, $fixture['kmt'], 'register', ['retention_years' => 7, 'revision_kind' => 'minor']);
            $this->fail('An unparseable prior label must never be guessed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('revision_label', $exception->errors());
            $this->assertStringContainsString('explicitly', $exception->errors()['revision_label'][0]);
            $this->assertStringContainsString('Rev 0', $exception->errors()['revision_label'][0]);
        }

        $registered = $lifecycle->act($next, $fixture['kmt'], 'register', ['retention_years' => 7, 'revision_label' => '1.1']);
        $this->assertSame('1.1', $registered->revision_label);
    }

    public function test_a_duplicate_revision_label_is_a_validation_error_not_a_server_error(): void
    {
        $fixture = $this->approvedFixture();
        $lifecycle = app(DocumentLifecycleService::class);
        $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'register', ['retention_years' => 7]);

        $next = $this->newApprovedVersion($fixture['document'], 2);

        try {
            $lifecycle->act($next, $fixture['kmt'], 'register', ['retention_years' => 7, 'revision_label' => '1.0']);
            $this->fail('A duplicate revision label must be refused.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('revision_label', $exception->errors());
        }

        $this->assertSame('approved', $next->fresh()->status);
        $this->assertNull($next->fresh()->revision_label);
    }

    public function test_registering_a_revision_supersedes_the_prior_release_and_records_an_sf_remark(): void
    {
        $fixture = $this->approvedFixture();
        $lifecycle = app(DocumentLifecycleService::class);
        $first = $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'register', ['retention_years' => 7]);

        $next = $this->newApprovedVersion($fixture['document'], 2);
        $registered = $lifecycle->act($next, $fixture['kmt'], 'register', [
            'retention_years' => 7,
            'revision_kind' => 'minor',
            'supersession_remark' => 'SF',
        ]);

        $prior = $first->fresh();
        $this->assertSame('superseded', $prior->status);
        $this->assertNotNull($prior->superseded_at);
        $this->assertSame('SF', $prior->supersession_remark);
        $this->assertSame(Institution::localDate(), $prior->supersession_remark_date->format('Y-m-d'));
        $this->assertSame('1.1', $registered->revision_label);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'version.superseded', 'target_id' => $prior->id]);
    }

    public function test_a_revision_registered_ahead_of_its_effectivity_date_stores_and_shows_all_three_dates(): void
    {
        $fixture = $this->approvedFixture();
        $lifecycle = app(DocumentLifecycleService::class);
        $first = $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'register', [
            'effective_date' => '2026-11-01',
            'retention_years' => 7,
        ]);

        $next = $this->newApprovedVersion($fixture['document'], 2);
        $future = '2027-06-15';
        $registered = $lifecycle->act($next, $fixture['kmt'], 'register', [
            'effective_date' => $future,
            'retention_years' => 7,
            'revision_kind' => 'minor',
        ]);

        $prior = $first->fresh();
        $this->assertSame('superseded', $prior->status);
        $this->assertNotNull($prior->superseded_at);
        $this->assertSame('1.1', $registered->revision_label);
        $this->assertSame($future, $registered->effective_date->format('Y-m-d'));
        $this->assertNotNull($registered->workflowDecisions()->where('decision_type', 'registered')->first()?->decided_at);

        // The registry payload exposes all three dates per version.
        $this->actingAs($fixture['kmt'])
            ->getJson('/api/documents')
            ->assertOk()
            ->assertJsonPath('data.0.versions.0.superseded_at', $prior->superseded_at->toISOString())
            ->assertJsonPath('data.0.versions.1.effective_date', $future)
            ->assertJsonPath('data.0.versions.1.registered_at', $registered->workflowDecisions()->where('decision_type', 'registered')->first()->decided_at->toISOString());

        $this->assertDatabaseHas('audit_events', [
            'document_id' => $fixture['document']->id,
            'event_type' => 'version.registered',
            'target_id' => $registered->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'document_id' => $fixture['document']->id,
            'event_type' => 'version.superseded',
            'target_id' => $prior->id,
        ]);
    }

    public function test_a_multi_role_owner_can_review_verify_and_approve_their_own_document(): void
    {
        $fixture = $this->fixture();
        $owner = $fixture['owner'];
        $unit = $fixture['unit'];
        $document = $fixture['document'];
        $workflow = app(DocumentWorkflowService::class);

        $this->role('OWNER_MULTI', 'Owner multi-role', $owner, $unit->id, [
            'document.review.division_head' => 'organizational_unit',
            'document.submission.verify' => 'institution',
            'document.master_copy.approve.manual_sop_guideline' => 'institution',
            'document.registry.view' => 'organizational_unit',
        ]);

        // Review at step 2.
        $reviewVersion = $document->versions()->create([
            'sequence_no' => 2,
            'status' => 'submitted',
            'workflow_step' => DocumentWorkflowService::STEP_DIVISION_HEAD,
            'workflow_pass_no' => 1,
            'created_by_user_id' => $owner->id,
        ]);
        $workflow->recordDecision($reviewVersion, $owner, 'reviewed', 'Self review.');
        $this->assertSame('in_review', $reviewVersion->fresh()->status);
        $reviewEvent = \App\Models\AuditEvent::query()
            ->where('event_type', 'version.reviewed')
            ->where('target_id', $reviewVersion->id)
            ->firstOrFail();
        $this->assertTrue((bool) ($reviewEvent->metadata['self_action'] ?? false));

        // Verify at step 3.
        $verifyVersion = $document->versions()->create([
            'sequence_no' => 3,
            'status' => 'in_review',
            'workflow_step' => DocumentWorkflowService::STEP_KMT_VERIFICATION,
            'workflow_pass_no' => 1,
            'created_by_user_id' => $owner->id,
        ]);
        $workflow->recordDecision($verifyVersion, $owner, 'verified', 'Self verify.');
        $this->assertSame('ready_for_approval', $verifyVersion->fresh()->status);
        $verifyEvent = \App\Models\AuditEvent::query()
            ->where('event_type', 'version.verified')
            ->where('target_id', $verifyVersion->id)
            ->firstOrFail();
        $this->assertTrue((bool) ($verifyEvent->metadata['self_action'] ?? false));

        // Approve at step 4.
        $approveVersion = $document->versions()->create([
            'sequence_no' => 4,
            'status' => 'ready_for_approval',
            'workflow_step' => DocumentWorkflowService::STEP_MCC_APPROVAL,
            'workflow_pass_no' => 1,
            'created_by_user_id' => $owner->id,
        ]);
        $workflow->recordDecision($approveVersion, $owner, 'approved');
        $this->assertSame('approved', $approveVersion->fresh()->status);
        $approveEvent = \App\Models\AuditEvent::query()
            ->where('event_type', 'workflow.approved')
            ->where('target_id', $approveVersion->id)
            ->firstOrFail();
        $this->assertTrue((bool) ($approveEvent->metadata['self_action'] ?? false));
    }

    public function test_an_owner_without_step_permission_cannot_act(): void
    {
        $fixture = $this->fixture();
        $version = $fixture['version'];

        $this->actingAs($fixture['owner'])
            ->postJson("/api/documents/{$fixture['document']->id}/versions/{$version->id}/workflow-decisions", [
                'decision_type' => 'reviewed',
            ])
            ->assertForbidden();

        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $version->fresh()->workflow_step);
    }

    public function test_a_different_users_actions_carry_no_self_action_flag(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed', 'Division review.');

        $event = \App\Models\AuditEvent::query()
            ->where('event_type', 'version.reviewed')
            ->where('target_id', $fixture['version']->id)
            ->firstOrFail();
        $this->assertFalse((bool) ($event->metadata['self_action'] ?? false));
    }

    public function test_wrong_step_actions_still_return_422(): void
    {
        $fixture = $this->fixture();

        $this->actingAs($fixture['kmt'])
            ->postJson("/api/documents/{$fixture['document']->id}/versions/{$fixture['version']->id}/workflow-decisions", [
                'decision_type' => 'verified',
            ])
            ->assertStatus(422);

        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $fixture['version']->fresh()->workflow_step);
    }

    public function test_the_same_kmt_account_may_verify_and_register_and_registration_clears_the_step(): void
    {
        $fixture = $this->fixture();
        $workflow = app(DocumentWorkflowService::class);
        $lifecycle = app(DocumentLifecycleService::class);

        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified', 'Checks resolved.');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');

        $this->assertContains('register', $lifecycle->availableActions($fixture['version']->fresh(), $fixture['kmt']));

        $registered = $lifecycle->act($fixture['version']->fresh(), $fixture['kmt'], 'register', ['retention_years' => 7]);

        $this->assertSame('released', $registered->status);
        $this->assertNull($registered->workflow_step);
    }

    public function test_a_draft_revision_no_longer_requires_or_accepts_a_revision_kind(): void
    {
        Storage::fake('local');
        $fixture = $this->approvedFixture();
        app(DocumentLifecycleService::class)->act($fixture['version']->fresh(), $fixture['kmt'], 'register', ['retention_years' => 7]);

        $file = new UploadedFile(
            base_path('../test-files/01-correct-procedure.pdf'),
            'revision.pdf',
            'application/pdf',
            null,
            true,
        );

        $this->actingAs($fixture['owner'])->postJson("/api/documents/{$fixture['document']->id}/versions", [
            'change_summary' => 'No revision kind is sent or stored at draft creation.',
            'revision_kind' => 'major',
            'files' => [$file],
        ])->assertCreated()->assertJsonPath('data.revision_label', null);

        $version = DocumentVersion::query()
            ->where('document_id', $fixture['document']->id)
            ->orderByDesc('sequence_no')
            ->first();
        $this->assertNull($version->revision_label);
        $this->assertNull($version->revision_kind);
    }

    public function test_the_register_endpoint_records_registration_and_returns_registration_fields(): void
    {
        $fixture = $this->approvedFixture();
        $future = now()->addDays(10)->toDateString();

        $this->registerRequest($fixture['kmt'], $fixture['document'], $fixture['version'], [
            'effective_date' => $future,
            'retention_years' => 7,
            'next_review_date' => now()->addDays(10)->addYears(3)->toDateString(),
        ])->assertOk()
            ->assertJsonPath('data.revision_label', '1.0')
            ->assertJsonPath('data.version_code', 'ONP-SRV-SEC-PROC-001 Rev 1.0')
            ->assertJsonPath('data.revision_status', 'registered')
            ->assertJsonPath('data.effective_date', $future)
            ->assertJsonPath('data.is_effective_from_future', true);

        $this->actingAs($fixture['kmt'])->getJson('/api/documents')
            ->assertOk()
            ->assertJsonPath('data.0.revision_label', '1.0')
            ->assertJsonPath('data.0.revision_status', 'registered')
            ->assertJsonPath('data.0.display_code', 'ONP-SRV-SEC-PROC-001 Rev 1.0')
            ->assertJsonPath('data.0.registered_by', $fixture['kmt']->name)
            ->assertJsonPath('data.0.effective_from', $future)
            ->assertJsonPath('data.0.is_effective_from_future', true);
    }

    public function test_the_register_endpoint_returns_422_for_a_duplicate_label(): void
    {
        $fixture = $this->approvedFixture();
        $this->registerRequest($fixture['kmt'], $fixture['document'], $fixture['version'])->assertOk();

        $next = $this->newApprovedVersion($fixture['document'], 2);
        $this->registerRequest($fixture['kmt'], $fixture['document'], $next, ['revision_label' => '1.0'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('revision_label');

        $this->assertSame('approved', $next->fresh()->status);
    }

    public function test_registration_is_forbidden_without_the_registration_permission(): void
    {
        $fixture = $this->approvedFixture();
        $formatReviewer = $this->user('format-reviewer@example.test');
        $this->role('KMT_FORMAT', 'KMT Format Reviewer', $formatReviewer, null, [
            'document.submission.verify' => 'institution',
            'document.registry.view' => 'institution',
        ]);

        foreach ([$fixture['owner'], $fixture['divisionHead'], $fixture['mcc'], $formatReviewer] as $actor) {
            $this->registerRequest($actor, $fixture['document'], $fixture['version'])
                ->assertForbidden();
        }

        $this->assertSame('approved', $fixture['version']->fresh()->status);
        $this->assertNull($fixture['version']->fresh()->revision_label);
    }

    public function test_registering_before_step_five_returns_422(): void
    {
        $fixture = $this->fixture();

        $this->registerRequest($fixture['kmt'], $fixture['document'], $fixture['version'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('action');

        $this->assertSame('submitted', $fixture['version']->fresh()->status);
        $this->assertNull($fixture['version']->fresh()->revision_label);
    }

    public function test_retired_lifecycle_actions_return_422_and_are_not_executed(): void
    {
        $fixture = $this->approvedFixture();
        $before = $fixture['version']->fresh();

        foreach (['propose_effective_date', 'confirm_effective_date', 'release'] as $action) {
            $this->actingAs($fixture['kmt'])
                ->postJson("/api/documents/{$fixture['document']->id}/versions/{$fixture['version']->id}/actions", ['action' => $action])
                ->assertStatus(422)
                ->assertJsonValidationErrors('action')
                ->assertJsonPath('errors.action.0', fn (string $message) => str_contains($message, 'retired') && str_contains($message, 'register'));
        }

        $after = $fixture['version']->fresh();
        $this->assertSame($before->status, $after->status);
        $this->assertSame($before->revision_label, $after->revision_label);
        $this->assertSame($before->version_code, $after->version_code);
    }

    public function test_the_registry_shows_pending_registration_before_and_registration_after(): void
    {
        $fixture = $this->approvedFixture();

        $this->actingAs($fixture['owner'])->getJson('/api/documents')
            ->assertOk()
            ->assertJsonPath('data.0.revision_label', null)
            ->assertJsonPath('data.0.revision_status', 'pending_registration')
            ->assertJsonPath('data.0.display_code', 'ONP-SRV-SEC-PROC-001')
            ->assertJsonPath('data.0.version_code', null)
            ->assertJsonPath('data.0.registered_at', null)
            ->assertJsonPath('data.0.versions.0.revision_label', null)
            ->assertJsonPath('data.0.versions.0.revision_status', 'pending_registration')
            ->assertJsonPath('data.0.versions.0.version_code', null);

        $future = now()->addDays(10)->toDateString();
        $this->registerRequest($fixture['kmt'], $fixture['document'], $fixture['version'], ['effective_date' => $future])->assertOk();

        $this->actingAs($fixture['owner'])->getJson('/api/documents')
            ->assertOk()
            ->assertJsonPath('data.0.revision_label', '1.0')
            ->assertJsonPath('data.0.revision_status', 'registered')
            ->assertJsonPath('data.0.display_code', 'ONP-SRV-SEC-PROC-001 Rev 1.0')
            ->assertJsonPath('data.0.versions.0.revision_label', '1.0')
            ->assertJsonPath('data.0.versions.0.version_code', 'ONP-SRV-SEC-PROC-001 Rev 1.0')
            ->assertJsonPath('data.0.effective_from', $future)
            ->assertJsonPath('data.0.is_effective_from_future', true)
            ->assertJsonPath('data.0.registered_by', $fixture['kmt']->name)
            ->assertJsonPath('data.0.next_review_date', now()->addDays(10)->addYears(3)->toDateString());
    }

    public function test_return_history_follows_the_existing_document_access_rules(): void
    {
        $fixture = $this->fixture();
        app(DocumentWorkflowService::class)->recordDecision(
            $fixture['version'],
            $fixture['divisionHead'],
            'returned_for_revision',
            'Owner-visible Division comment.',
        );

        $this->actingAs($fixture['owner'])->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(1, 'data.0.versions.0.return_history')
            ->assertJsonPath('data.0.versions.0.return_history.0.reason', 'Owner-visible Division comment.')
            ->assertJsonPath('data.0.versions.0.return_history.0.actor', $fixture['divisionHead']->name)
            ->assertJsonPath('data.0.versions.0.return_history.0.step_no', 2)
            ->assertJsonPath('data.0.versions.0.return_history.0.pass_no', 1)
            ->assertJsonPath('data.0.versions.0.return_reason.reason', 'Owner-visible Division comment.');

        // A unit-scoped viewer outside the owning unit sees the register but not this document.
        $this->actingAs($fixture['outsideDivisionHead'])->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $unrelated = $this->user('unrelated@example.test');
        $this->actingAs($unrelated)->getJson('/api/documents')->assertForbidden();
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

    public function test_a_direct_to_mcc_approval_ends_at_kmt_registration_like_the_normal_flow(): void
    {
        $fixture = $this->fixture();
        $fixture['unit']->update(['direct_to_mcc' => true]);
        $version = $fixture['document']->versions()->create([
            'sequence_no' => 2,
            'status' => 'draft',
            'workflow_step' => null,
            'workflow_pass_no' => 0,
            'created_by_user_id' => $fixture['owner']->id,
        ]);
        $workflow = app(DocumentWorkflowService::class);

        // No Reviewer chosen: the committee may submit directly to MCC.
        $workflow->begin($version, $fixture['document'], $fixture['owner']);

        $direct = $version->fresh();
        $this->assertSame('submitted', $direct->status);
        $this->assertSame(DocumentWorkflowService::STEP_DIRECT_MCC, $direct->workflow_step);
        $this->assertNull($direct->reviewer_id);
        $this->assertDatabaseHas('audit_events', [
            'document_id' => $fixture['document']->id,
            'actor_user_id' => $fixture['owner']->id,
            'event_type' => 'document.submission.direct_to_mcc',
        ]);

        $workflow->recordDecision($direct, $fixture['mcc'], 'approved');

        $approved = $version->fresh();
        $this->assertSame('approved', $approved->status);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_REGISTRATION, $approved->workflow_step);
        $this->assertNotSame('released', $approved->status);
        $this->assertNull($approved->revision_label);
        $this->assertDatabaseHas('audit_events', [
            'document_id' => $fixture['document']->id,
            'actor_user_id' => $fixture['mcc']->id,
            'event_type' => 'workflow.approved',
        ]);
    }

    public function test_a_returned_document_keeps_its_reviewer_and_blocks_another_submission_to_them(): void
    {
        $fixture = $this->fixture();
        $fixture['version']->update(['reviewer_id' => $fixture['divisionHead']->id]);
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['divisionHead'], 'returned_for_revision', 'Fix the scope section.');

        $returned = $fixture['version']->fresh();
        $this->assertSame('returned_for_revision', $returned->status);
        $this->assertSame($fixture['divisionHead']->id, $returned->reviewer_id);

        $other = $fixture['document']->versions()->create([
            'sequence_no' => 2,
            'status' => 'draft',
            'workflow_step' => null,
            'workflow_pass_no' => 0,
            'created_by_user_id' => $fixture['owner']->id,
        ]);

        try {
            $workflow->begin($other, $fixture['document'], $fixture['owner'], $fixture['divisionHead']->id);
            $this->fail('A Reviewer holding a returned document must not accept a second submission.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        $this->assertSame('draft', $other->fresh()->status);
    }

    public function test_a_resubmission_goes_back_to_the_same_reviewer(): void
    {
        $fixture = $this->fixture();
        $fixture['version']->update(['reviewer_id' => $fixture['divisionHead']->id]);
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['divisionHead'], 'returned_for_revision', 'Fix the revision history.');
        $returned = $fixture['version']->fresh();

        try {
            $workflow->begin($returned, $fixture['document'], $fixture['owner'], $fixture['kmt']->id);
            $this->fail('A resubmission must not swap in a different Reviewer.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }

        $workflow->begin($returned, $fixture['document'], $fixture['owner']);

        $resubmitted = $fixture['version']->fresh();
        $this->assertSame(2, (int) $resubmitted->workflow_pass_no);
        $this->assertSame('submitted', $resubmitted->status);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $resubmitted->workflow_step);
        $this->assertSame($fixture['divisionHead']->id, $resubmitted->reviewer_id);
    }

    public function test_forwarding_to_kmt_frees_the_reviewer(): void
    {
        $fixture = $this->fixture();
        $fixture['version']->update(['reviewer_id' => $fixture['divisionHead']->id]);
        $workflow = app(DocumentWorkflowService::class);

        $workflow->recordDecision($fixture['version']->fresh(), $fixture['divisionHead'], 'reviewed');

        $forwarded = $fixture['version']->fresh();
        $this->assertSame('in_review', $forwarded->status);
        $this->assertSame(DocumentWorkflowService::STEP_KMT_VERIFICATION, $forwarded->workflow_step);

        // The Reviewer no longer holds the document, so a new submission may use them.
        $other = $fixture['document']->versions()->create([
            'sequence_no' => 2,
            'status' => 'draft',
            'workflow_step' => null,
            'workflow_pass_no' => 0,
            'created_by_user_id' => $fixture['owner']->id,
        ]);
        $workflow->begin($other, $fixture['document'], $fixture['owner'], $fixture['divisionHead']->id);

        $this->assertSame('submitted', $other->fresh()->status);
        $this->assertSame($fixture['divisionHead']->id, $other->fresh()->reviewer_id);
    }

    public function test_a_system_administrator_can_release_a_deactivated_reviewer_with_a_reason(): void
    {
        $fixture = $this->fixture();
        $fixture['version']->update(['reviewer_id' => $fixture['divisionHead']->id]);
        $fixture['divisionHead']->update(['is_active' => false]);

        $admin = $this->user('system-admin@example.test');
        $admin->update(['is_system_admin' => true]);

        $this->actingAs($admin)
            ->postJson("/api/admin/documents/{$fixture['document']->id}/versions/{$fixture['version']->id}/reviewer", [
                'reason' => 'Reviewer account was deactivated.',
            ])
            ->assertOk();

        $released = $fixture['version']->fresh();
        $this->assertNull($released->reviewer_id);
        $this->assertDatabaseHas('audit_events', [
            'document_id' => $fixture['document']->id,
            'target_type' => 'document_version',
            'target_id' => $fixture['version']->id,
            'actor_user_id' => $admin->id,
            'event_type' => 'document.reviewer.released',
            'reason' => 'Reviewer account was deactivated.',
        ]);
    }

    public function test_only_a_system_administrator_can_release_a_reviewer_and_only_when_stuck(): void
    {
        $fixture = $this->fixture();
        $fixture['version']->update(['reviewer_id' => $fixture['divisionHead']->id]);
        $path = "/api/admin/documents/{$fixture['document']->id}/versions/{$fixture['version']->id}/reviewer";

        $this->actingAs($fixture['owner'])
            ->postJson($path, ['reason' => 'Not an administrator.'])
            ->assertForbidden();

        $admin = $this->user('system-admin-2@example.test');
        $admin->update(['is_system_admin' => true]);

        // The Reviewer is still active in the committee, so there is nothing to release.
        $this->actingAs($admin)
            ->postJson($path, ['reason' => 'Trying to release an active Reviewer.'])
            ->assertStatus(422);

        $this->assertSame($fixture['divisionHead']->id, $fixture['version']->fresh()->reviewer_id);
    }

    /** @param array<string, mixed> $overrides */
    private function registrationInput(array $overrides = []): array
    {
        return $overrides + ['effective_date' => now()->toDateString(), 'retention_years' => 7];
    }

    /** @param array<string, mixed> $overrides */
    private function registerRequest(User $actor, Document $document, DocumentVersion $version, array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($actor)->postJson(
            "/api/documents/{$document->id}/versions/{$version->id}/actions",
            ['action' => 'register', 'retention_years' => 7] + $overrides,
        );
    }

    /** @return array<string, mixed> */
    private function approvedFixture(string $documentTypeCode = 'PROC'): array
    {
        $fixture = $this->fixture($documentTypeCode);
        $workflow = app(DocumentWorkflowService::class);
        $workflow->recordDecision($fixture['version'], $fixture['divisionHead'], 'reviewed');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['kmt'], 'verified', 'Checks resolved.');
        $workflow->recordDecision($fixture['version']->fresh(), $fixture['mcc'], 'approved');

        return $fixture;
    }

    private function newApprovedVersion(Document $document, int $sequenceNo): DocumentVersion
    {
        return $document->versions()->create([
            'sequence_no' => $sequenceNo,
            'status' => 'approved',
            'workflow_step' => DocumentWorkflowService::STEP_KMT_REGISTRATION,
            'workflow_pass_no' => 1,
            'created_by_user_id' => $document->owner_user_id,
        ]);
    }

    /** @param array<string, mixed> $fixture */
    private function assertReturnedToOwner(DocumentVersion $version, Document $document): void
    {
        $returned = $version->fresh();
        $this->assertSame('returned_for_revision', $returned->status);
        $this->assertNull($returned->workflow_step);
        $this->assertDatabaseHas('audit_events', ['document_id' => $document->id, 'event_type' => 'version.returned_for_revision']);
    }

    private function assertReturnHistoryContains(DocumentVersion $version, string $comment, string $stepKey, int $passNo): void
    {
        $history = app(DocumentWorkflowService::class)->returnHistoryFor($version->fresh());

        $this->assertTrue(collect($history)->contains(fn (array $entry) => $entry['reason'] === $comment
            && $entry['pass_no'] === $passNo
            && $entry['step_label'] !== null), 'The return history must keep the comment, step, and pass.');
        $this->assertDatabaseHas('document_workflow_decisions', [
            'document_version_id' => $version->id,
            'step_key' => $stepKey,
            'pass_no' => $passNo,
            'comment' => $comment,
        ]);
    }

    /** @param array<string, mixed> $fixture */
    private function assertResubmissionStartsAtStepTwo(array $fixture): void
    {
        $version = $fixture['version']->fresh();
        $this->assertSame(2, $version->workflow_pass_no);
        $this->assertSame('submitted', $version->status);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $version->workflow_step);
    }

    /** @param array<string, mixed> $fixture */
    private function assertDirectToMccIsRefused(array $fixture): void
    {
        $this->decide($fixture['kmt'], $fixture['document'], $fixture['version']->fresh(), 'verified')->assertStatus(422);
        $this->decide($fixture['mcc'], $fixture['document'], $fixture['version']->fresh(), 'approved')->assertStatus(422);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $fixture['version']->fresh()->workflow_step);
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
            'current_revision_label' => null,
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
        $email = str_replace('@', '-'.substr(bin2hex(random_bytes(4)), 0, 8).'@', $email);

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
