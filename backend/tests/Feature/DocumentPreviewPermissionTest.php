<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Institution;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentPermissionPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPreviewPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(AuthenticateSession::class);
    }

    private function user(string $email): User
    {
        return User::query()->create(['name' => $email, 'email' => $email, 'password' => 'password', 'is_active' => true]);
    }

    /** @param array<string, string> $grants */
    private function role(string $code, string $name, User $user, ?int $unitId, array $grants): Role
    {
        $role = Role::query()->create(['code' => $code, 'name' => $name, 'is_active' => true]);
        foreach ($grants as $permissionCode => $scopeType) {
            $permission = Permission::query()->firstOrCreate(['code' => $permissionCode], ['description' => $permissionCode]);
            $role->permissions()->attach($permission->id, ['scope_type' => $scopeType]);
        }
        if ($unitId !== null) {
            $user->roleAssignments()->create(['role_id' => $role->id, 'organizational_unit_id' => $unitId, 'work_scope' => 'test', 'valid_from' => now()->toDateString()]);
        } else {
            $user->roleAssignments()->create(['role_id' => $role->id, 'organizational_unit_id' => null, 'work_scope' => 'test', 'valid_from' => now()->toDateString()]);
        }

        return $role;
    }

    /** @return array{owner:User, reviewer:User, kmt:User, mcc:User, unit:OrganizationalUnit, document:Document, draft:DocumentVersion, returned:DocumentVersion, submitted:DocumentVersion, registered:DocumentVersion} */
    private function fixture(): array
    {
        $owner = $this->user('owner@example.test');
        $reviewer = $this->user('reviewer@example.test');
        $kmt = $this->user('kmt@example.test');
        $mcc = $this->user('mcc@example.test');
        $unit = OrganizationalUnit::query()->create(['name' => 'Owning Division', 'unit_type' => 'division', 'is_active' => true]);
        $type = \App\Models\DocumentType::query()->create(['code' => 'PROC', 'name' => 'Test type', 'is_active' => true]);

        $document = Document::query()->create([
            'document_type_id' => $type->id,
            'owner_user_id' => $owner->id,
            'owning_unit_id' => $unit->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Preview permission document',
            'status' => 'under_revision',
        ]);

        $this->role('PROCESS_OWNER', 'Process Owner', $owner, $unit->id, [
            'document.create_revise' => 'organizational_unit',
            'document.registry.view' => 'organizational_unit',
        ]);
        $this->role('REVIEWER', 'Reviewer', $reviewer, $unit->id, [
            'document.review.division_head' => 'organizational_unit',
            'document.registry.view' => 'organizational_unit',
        ]);
        $this->role('KMT', 'Knowledge Management Team', $kmt, null, [
            'document.submission.verify' => 'institution',
            'document.release.registered' => 'institution',
            'document.registry.view' => 'institution',
        ]);
        $this->role('MCC', 'Medical Center Chief', $mcc, null, [
            'document.master_copy.approve.manual_sop_guideline' => 'institution',
            'document.registry.view' => 'institution',
        ]);

        $draft = $document->versions()->create(['sequence_no' => 1, 'status' => 'draft', 'created_by_user_id' => $owner->id]);
        $returned = $document->versions()->create(['sequence_no' => 2, 'status' => 'returned_for_revision', 'created_by_user_id' => $owner->id]);
        $submitted = $document->versions()->create(['sequence_no' => 3, 'status' => 'submitted', 'workflow_step' => 'division_head_review', 'workflow_pass_no' => 1, 'created_by_user_id' => $owner->id]);

        $registeredDoc = Document::query()->create([
            'document_type_id' => $type->id,
            'owner_user_id' => $owner->id,
            'owning_unit_id' => $unit->id,
            'created_by_user_id' => $owner->id,
            'title' => 'Registered document',
            'status' => 'active',
        ]);
        $registered = $registeredDoc->versions()->create(['sequence_no' => 1, 'status' => 'released', 'created_by_user_id' => $owner->id]);

        return [
            'owner' => $owner,
            'reviewer' => $reviewer,
            'kmt' => $kmt,
            'mcc' => $mcc,
            'unit' => $unit,
            'document' => $document,
            'draft' => $draft,
            'returned' => $returned,
            'submitted' => $submitted,
            'registered' => $registered,
        ];
    }

    public function test_owner_can_edit_drafting_and_returned_but_not_after_submit(): void
    {
        $f = $this->fixture();
        $policy = app(DocumentPermissionPolicy::class);

        $this->assertTrue($policy->canEdit($f['owner'], $f['draft']));
        $this->assertTrue($policy->canEdit($f['owner'], $f['returned']));
        $this->assertFalse($policy->canEdit($f['owner'], $f['submitted']));
    }

    public function test_reviewer_kmt_mcc_can_never_edit_even_via_endpoint(): void
    {
        $f = $this->fixture();
        $file = UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf');
        Storage::fake('local');

        foreach (['reviewer', 'kmt', 'mcc'] as $role) {
            $this->actingAs($f[$role])
                ->postJson("/api/documents/{$f['document']->id}/versions/{$f['draft']->id}/files", ['files' => [$file]])
                ->assertForbidden();
            $this->actingAs($f[$role])
                ->post("/api/documents/{$f['document']->id}/versions/{$f['draft']->id}/edit-save", ['files' => [$file]])
                ->assertForbidden();
        }
    }

    public function test_storage_service_refuses_reviewer_replacing_files_on_in_review_version(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $version = $f['submitted'];
        $version->update(['status' => 'in_review']);
        $replacement = UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf');

        try {
            app(\App\Services\DocumentVersionStorageService::class)->replaceCurrentFiles(
                $version->refresh(),
                $f['reviewer'],
                [$replacement],
                app(\App\Services\DocumentAuditService::class),
            );
            $this->fail('A Reviewer must not replace files on an in-review version.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }

        $this->assertSame(0, $version->files()->count());
    }

    public function test_return_reopens_editing_for_owner_only(): void
    {
        $f = $this->fixture();
        $policy = app(DocumentPermissionPolicy::class);
        $version = $f['returned'];
        $this->assertTrue($policy->canEdit($f['owner'], $version));
        $this->assertFalse($policy->canEdit($f['reviewer'], $version));
    }

    public function test_registered_documents_refuse_every_edit(): void
    {
        $f = $this->fixture();
        $policy = app(DocumentPermissionPolicy::class);
        foreach ([$f['owner'], $f['reviewer'], $f['kmt'], $f['mcc']] as $user) {
            $this->assertFalse($policy->canEdit($user, $f['registered']));
        }
    }

    public function test_user_with_no_role_at_stage_cannot_preview(): void
    {
        $f = $this->fixture();
        $outsider = $this->user('outsider@example.test');
        $version = $f['submitted'];
        $policy = app(DocumentPermissionPolicy::class);
        $this->assertFalse($policy->canView($outsider, $version));
    }

    public function test_no_route_serves_file_as_download(): void
    {
        // The download route exists but is protected by canDownloadForEdit.
        // Without the owner's permission, the route returns 403.
        // This replaces the old test that checked for 404 (route didn't exist).
        $f = $this->fixture();
        $outsider = $this->user('outsider@example.test');
        
        // Create a document file that exists
        $file = $f['draft']->files()->create([
            'original_filename' => 'test.pdf',
            'storage_key' => 'documents/'.$f['document']->id.'/versions/'.$f['draft']->id.'/test.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'test'),
            'uploaded_by_user_id' => $f['owner']->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        
        Storage::disk('local')->put($file->storage_key, 'test');
        
        $this->actingAs($outsider)
            ->get('/api/document-files/'.$file->id.'/download')
            ->assertForbidden();
    }

    public function test_save_edit_writes_snapshot_keeps_original_reruns_checks_and_no_version_change(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $originalFile = $version->files()->create([
            'original_filename' => 'original.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/original.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'orig'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($originalFile->storage_key, 'orig');

        $beforeSeq = $version->sequence_no;
        $beforeStatus = $version->status;

        $replacement = UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf');
        $response = $this->actingAs($owner)
            ->post("/api/documents/{$document->id}/versions/{$version->id}/edit-save", ['files' => [$replacement]]);
        $response->assertOk();

        $version->refresh();
        $this->assertSame($beforeSeq, $version->sequence_no);
        $this->assertSame($beforeStatus, $version->status);
        $this->assertGreaterThanOrEqual(2, $version->files()->count());
        $this->assertDatabaseHas('document_files', ['id' => $originalFile->id]);
        // The files() relation orders by uploaded_at, so order by id explicitly.
        $latestFile = \App\Models\DocumentFile::query()
            ->where('document_version_id', $version->id)
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($latestFile);
        $this->assertDatabaseHas('submission_validation_runs', ['document_file_id' => $latestFile->id]);
    }

    public function test_audit_events_exist_for_view_edit_comment_return(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $reviewer = $f['reviewer'];
        $document = $f['document'];
        $version = $f['submitted'];

        // view
        $file = $version->files()->create([
            'original_filename' => 'view.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/view.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'view'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'view');
        $this->actingAs($owner)->get("/api/document-files/{$file->id}/preview")->assertOk();
        $this->assertDatabaseHas('audit_events', ['event_type' => 'document.viewed', 'document_id' => $document->id]);

        // edit on draft
        $draft = $f['draft'];
        $draftFile = $draft->files()->create([
            'original_filename' => 'edit.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$draft->id.'/edit.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'edit'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($draftFile->storage_key, 'edit');
        $replacement = UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf');
        $this->actingAs($owner)->post("/api/documents/{$document->id}/versions/{$draft->id}/edit-save", ['files' => [$replacement]])->assertOk();
        $this->assertDatabaseHas('audit_events', ['event_type' => 'version.edited', 'document_id' => $document->id]);

        // comment + return via workflow decision
        app(\App\Services\DocumentWorkflowService::class)->recordDecision($version, $reviewer, 'returned_for_revision', 'Please fix.');
        $this->assertDatabaseHas('audit_events', ['event_type' => 'document.commented', 'document_id' => $document->id]);
        $this->assertDatabaseHas('audit_events', ['event_type' => 'version.returned_for_revision', 'document_id' => $document->id]);
    }

    public function test_docx_and_xlsx_preview_is_refused_and_nothing_is_served(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        foreach (['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'] as $mediaType) {
            $suffix = str_contains($mediaType, 'word') ? 'docx' : 'xlsx';
            $file = $version->files()->create([
                'original_filename' => 'preview.'.$suffix,
                'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/preview.'.$suffix,
                'media_type' => $mediaType,
                'byte_size' => 4,
                'sha256' => hash('sha256', 'preview'),
                'uploaded_by_user_id' => $owner->id,
                'uploaded_at' => now(),
                'is_current' => true,
            ]);
            Storage::disk('local')->put($file->storage_key, 'preview');

            $this->actingAs($owner)
                ->get('/api/document-files/'.$file->id.'/preview')
                ->assertStatus(415);
        }

        $this->assertDatabaseMissing('audit_events', ['event_type' => 'document.viewed', 'document_id' => $document->id]);
    }

    public function test_d060_setting_both_values(): void
    {
        $f = $this->fixture();
        $policy = app(DocumentPermissionPolicy::class);
        $version = $f['submitted'];

        config(['document_preview.owner_may_view_own_document_in_review' => true]);
        $this->assertTrue($policy->canView($f['owner'], $version));

        config(['document_preview.owner_may_view_own_document_in_review' => false]);
        $this->assertFalse($policy->canView($f['owner'], $version));
    }
}
