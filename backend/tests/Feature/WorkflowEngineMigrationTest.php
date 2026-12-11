<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentCodeComponent;
use App\Models\DocumentType;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentWorkflowService;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Retiring the configurable workflow engine also retired the same-KMT
 * verify/release setting. The Phase 4B title-size setting and its change
 * history are unrelated and must survive the migration untouched.
 */
class WorkflowEngineMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(AuthenticateSession::class);

        // Both tests rewind the 000017 migration with DDL. MySQL commits implicitly
        // on DDL, which destroys the wrapping transaction RefreshDatabase relies on
        // and makes a later DB::transaction fail on a missing savepoint. Build a
        // clean schema per test instead, and skip DatabaseMigrations' rollback:
        // the workflow creates notifications, and 000015's down() refuses to drop
        // operational-evidence tables that hold rows.
        $this->artisan('migrate:fresh')->run();
        $this->markSetupComplete();
    }

    protected function tearDown(): void
    {
        // These tests write rows outside a transaction, and later RefreshDatabase
        // classes reuse this schema without re-migrating. Rebuild it so no fixture
        // rows (for example a duplicate document_code_components source_key) leak
        // into the rest of the suite.
        $this->artisan('migrate:fresh')->run();
        parent::tearDown();
    }

    public function test_retiring_the_workflow_engine_keeps_the_title_size_setting_and_its_history(): void
    {
        $actor = User::query()->create([
            'name' => 'Migration Actor',
            'email' => 'migration-actor@example.test',
            'password' => 'password',
            'is_active' => true,
        ]);
        $migration = require database_path('migrations/2026_11_25_000017_replace_workflow_engine_with_fixed_flow.php');

        // Recreate the state immediately before the migration ran: both settings
        // and both histories existed.
        $migration->down();
        DB::table('phase4b_settings')->insert([
            ['key' => 'title_size_pt', 'value' => '16', 'changed_by_user_id' => $actor->id, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'same_kmt_verify_release', 'value' => '1', 'changed_by_user_id' => $actor->id, 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('phase4b_setting_history')->insert([
            ['key' => 'title_size_pt', 'old_value' => '14', 'new_value' => '16', 'changed_by_user_id' => $actor->id, 'changed_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'same_kmt_verify_release', 'old_value' => '0', 'new_value' => '1', 'changed_by_user_id' => $actor->id, 'changed_at' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $migration->up();

        $this->assertDatabaseHas('phase4b_settings', ['key' => 'title_size_pt', 'value' => '16', 'changed_by_user_id' => $actor->id]);
        $this->assertDatabaseHas('phase4b_setting_history', [
            'key' => 'title_size_pt',
            'old_value' => '14',
            'new_value' => '16',
            'changed_by_user_id' => $actor->id,
        ]);
        $this->assertDatabaseMissing('phase4b_settings', ['key' => 'same_kmt_verify_release']);
        $this->assertDatabaseMissing('phase4b_setting_history', ['key' => 'same_kmt_verify_release']);
        $this->assertSame(1, DB::table('phase4b_settings')->count());
        $this->assertSame(1, DB::table('phase4b_setting_history')->count());
    }

    public function test_a_version_the_migration_sends_back_can_be_resubmitted_by_its_owner_into_step_two(): void
    {
        Storage::fake('local');
        $owner = User::query()->create([
            'name' => 'Migration Owner',
            'email' => 'migration-owner@example.test',
            'password' => 'password',
            'is_active' => true,
        ]);
        $unit = OrganizationalUnit::query()->create(['name' => 'Migration Unit', 'unit_type' => 'service', 'is_active' => true]);
        $documentType = DocumentType::query()->create(['code' => 'PROC', 'name' => 'Procedure', 'is_active' => true]);
        $document = Document::query()->create([
            'document_type_id' => $documentType->id,
            'owner_user_id' => $owner->id,
            'owning_unit_id' => $unit->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Migration return document',
            'current_revision_label' => '1.0',
            'status' => 'under_revision',
        ]);

        $serviceComponent = $this->codeComponent('service', 'SRV');
        $sectionComponent = $this->codeComponent('section_unit', 'SEC', $serviceComponent->id);
        $typeComponent = $this->codeComponent('document_type', 'PROC');
        $baseCode = 'ONP-SRV-SEC-PROC-001';
        $document->masterCodeRegisterEntry()->create([
            'service_component_id' => $serviceComponent->id,
            'section_component_id' => $sectionComponent->id,
            'document_type_component_id' => $typeComponent->id,
            'code_prefix' => 'ONP-SRV-SEC-PROC',
            'sequence_number' => 1,
            'base_code' => $baseCode,
            'requested_by_user_id' => $owner->id,
            'assigned_by_user_id' => $owner->id,
            'requested_at' => now(),
            'assigned_at' => now(),
        ]);

        $version = $document->versions()->create([
            'sequence_no' => 1,
            'revision_label' => '1.0',
            'status' => 'in_review',
            'created_by_user_id' => $owner->id,
        ]);
        $bytes = "%PDF-1.4\n1 0 obj\n<< /Length 60 >>\nstream\nBT /F1 12 Tf (".$baseCode.") Tj ET\nendstream\nendobj\ntrailer\n<< /Size 2 >>\n%%EOF\n";
        Storage::disk('local')->put('migration/returned.pdf', $bytes);
        $version->files()->create([
            'original_filename' => 'returned.pdf',
            'storage_key' => 'migration/returned.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
        ]);

        $role = Role::query()->create(['code' => 'PROCESS_OWNER', 'name' => 'Process Owner', 'is_active' => true]);
        foreach (['document.create_revise', 'document.registry.view'] as $permissionCode) {
            $permission = Permission::query()->create(['code' => $permissionCode, 'description' => $permissionCode.' test permission.']);
            $role->permissions()->attach($permission->id, ['scope_type' => 'organizational_unit']);
        }
        $owner->roleAssignments()->create([
            'role_id' => $role->id,
            'organizational_unit_id' => $unit->id,
            'work_scope' => 'Migration resubmission scope',
            'valid_from' => now()->toDateString(),
        ]);

        // Submission now needs a free Reviewer in the owning committee (Q3 / D-082).
        $reviewer = User::query()->create([
            'name' => 'Migration Reviewer',
            'email' => 'migration-reviewer@example.test',
            'password' => 'password',
            'is_active' => true,
        ]);
        $reviewerRole = Role::query()->create(['code' => 'DIVISION_HEAD', 'name' => 'Reviewer', 'is_active' => true]);
        $reviewPermission = Permission::query()->create(['code' => 'document.review.division_head', 'description' => 'Division review.']);
        $reviewerRole->permissions()->attach($reviewPermission->id, ['scope_type' => 'organizational_unit']);
        $reviewer->roleAssignments()->create([
            'role_id' => $reviewerRole->id,
            'organizational_unit_id' => $unit->id,
            'work_scope' => 'Migration resubmission review',
            'valid_from' => now()->toDateString(),
        ]);

        // Rewind to the engine the migration replaced and plant the rows it reads.
        $migration = require database_path('migrations/2026_11_25_000017_replace_workflow_engine_with_fixed_flow.php');
        $migration->down();

        $templateId = DB::table('workflow_templates')->insertGetId([
            'template_key' => 'migration-test',
            'name' => 'Migration test template',
            'description' => null,
            'is_active' => true,
            'created_by_user_id' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $templateVersionId = DB::table('workflow_template_versions')->insertGetId([
            'workflow_template_id' => $templateId,
            'version_no' => 1,
            'document_type_id' => $documentType->id,
            'category_id' => null,
            'organizational_unit_id' => null,
            'trigger_event' => 'version.submitted',
            'status' => 'published',
            'published_by_user_id' => $owner->id,
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('workflow_instances')->insert([
            'document_version_id' => $version->id,
            'workflow_template_version_id' => $templateVersionId,
            'status' => 'in_progress',
            'started_by_user_id' => $owner->id,
            'started_at' => now(),
            'completed_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration->up();

        $returned = $version->fresh();
        $this->assertSame('returned_for_revision', $returned->status);
        $this->assertNull($returned->workflow_step);
        $this->assertSame(0, (int) $returned->workflow_pass_no);

        // The owner resubmits the returned version: the new flow opens at step 2,
        // not at KMT verification or MCC approval.
        $this->actingAs($owner)
            ->postJson("/api/documents/{$document->id}/versions/{$version->id}/actions", ['action' => 'submit', 'reviewer_id' => $reviewer->id])
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.workflow.step', DocumentWorkflowService::STEP_DIVISION_HEAD)
            ->assertJsonPath('data.workflow.step_no', 2);

        $resubmitted = $version->fresh();
        $this->assertSame('submitted', $resubmitted->status);
        $this->assertSame(DocumentWorkflowService::STEP_DIVISION_HEAD, $resubmitted->workflow_step);
        $this->assertSame(1, (int) $resubmitted->workflow_pass_no);
        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'workflow.started',
            'target_type' => 'document_version',
            'target_id' => $version->id,
        ]);
    }

    private function codeComponent(string $type, string $code, ?int $parentId = null): DocumentCodeComponent
    {
        return DocumentCodeComponent::query()->create([
            'source_key' => $type.'-'.$code,
            'parent_service_id' => $parentId,
            'component_type' => $type,
            'code' => $code,
            'name' => $code,
            'source_group' => 'Migration test fixture',
            'is_conflicted' => false,
            'is_active' => true,
        ]);
    }
}
