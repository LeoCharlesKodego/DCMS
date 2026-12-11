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

class DocumentDownloadFallbackTest extends TestCase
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
            'title' => 'Download fallback document',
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

    public function test_policy_canDownloadForEdit_owner_drafting_and_returned_provider_none(): void
    {
        $f = $this->fixture();
        config(['document_preview.editor_provider' => 'none']);
        $policy = app(DocumentPermissionPolicy::class);

        $this->assertTrue($policy->canDownloadForEdit($f['owner'], $f['draft']));
        $this->assertTrue($policy->canDownloadForEdit($f['owner'], $f['returned']));
    }

    public function test_policy_canDownloadForEdit_owner_not_after_submit_or_registered(): void
    {
        $f = $this->fixture();
        config(['document_preview.editor_provider' => 'none']);
        $policy = app(DocumentPermissionPolicy::class);

        $this->assertFalse($policy->canDownloadForEdit($f['owner'], $f['submitted']));
        $this->assertFalse($policy->canDownloadForEdit($f['owner'], $f['registered']));
    }

    public function test_policy_canDownloadForEdit_non_owner_cannot_even_when_drafting(): void
    {
        $f = $this->fixture();
        config(['document_preview.editor_provider' => 'none']);
        $policy = app(DocumentPermissionPolicy::class);

        $this->assertFalse($policy->canDownloadForEdit($f['reviewer'], $f['draft']));
        $this->assertFalse($policy->canDownloadForEdit($f['kmt'], $f['draft']));
        $this->assertFalse($policy->canDownloadForEdit($f['mcc'], $f['draft']));
    }

    public function test_policy_canDownloadForEdit_refuses_when_provider_not_none(): void
    {
        $f = $this->fixture();
        $policy = app(DocumentPermissionPolicy::class);

        config(['document_preview.editor_provider' => 'onlyoffice']);
        $this->assertFalse($policy->canDownloadForEdit($f['owner'], $f['draft']));

        config(['document_preview.editor_provider' => 'zetaoffice']);
        $this->assertFalse($policy->canDownloadForEdit($f['owner'], $f['draft']));
    }

    public function test_policy_canDownloadForEdit_unknown_provider_refuses(): void
    {
        $f = $this->fixture();
        $policy = app(DocumentPermissionPolicy::class);

        config(['document_preview.editor_provider' => 'bogus']);
        $this->assertFalse($policy->canDownloadForEdit($f['owner'], $f['draft']));
    }

    public function test_download_route_serves_only_owner_drafting_returned_provider_none(): void
    {
        Storage::fake('local', ['document-flow/', 'documents/']);
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];
        $fileContent = 'draft';
        $fileSha = hash('sha256', $fileContent);
        $file = $version->files()->create([
            'original_filename' => 'draft.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => strlen($fileContent),
            'sha256' => $fileSha,
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, $fileContent);

        config(['document_preview.editor_provider' => 'none']);

        $response = $this->actingAs($owner)->get('/api/document-files/'.$file->id.'/download');
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('Content-Disposition', 'attachment; filename=draft.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // The response body itself must be the stored bytes.
        $this->assertSame($fileSha, hash('sha256', $this->servedBody($response)));

        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'document.downloaded_for_edit',
            'document_id' => $document->id,
            'actor_user_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'document.downloaded_for_edit',
            'target_type' => 'document_file',
            'target_id' => $file->id,
        ]);
    }

    public function test_font_reader_failure_still_serves_download_and_reports_no_fonts(): void
    {
        Storage::fake('local', ['document-flow/', 'documents/']);
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];
        $fileContent = 'draft-docx';
        $fileSha = hash('sha256', $fileContent);
        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => strlen($fileContent),
            'sha256' => $fileSha,
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, $fileContent);

        // Every font read fails: neither endpoint may fail because of it.
        $this->app->instance(\App\Services\DocumentFontReader::class, new class extends \App\Services\DocumentFontReader {
            public function detectedFonts(string $docxPath): array
            {
                throw new \RuntimeException('The DOCX package could not be opened.');
            }
        });

        config(['document_preview.editor_provider' => 'none']);

        // The download must still serve the stored bytes as an attachment.
        $download = $this->actingAs($owner)->get('/api/document-files/'.$file->id.'/download');
        $download->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('Content-Disposition', 'attachment; filename=draft.docx')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($fileSha, hash('sha256', $this->servedBody($download)));

        // The context must still report that the Owner may download, with no fonts.
        $context = $this->actingAs($owner)->getJson('/api/document-files/'.$file->id.'/context');
        $context->assertOk()
            ->assertJsonFragment(['can_download_for_edit' => true]);
        $this->assertSame([], $context->json('detected_fonts'));

        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'document.downloaded_for_edit',
            'document_id' => $document->id,
            'actor_user_id' => $owner->id,
        ]);
    }

    public function test_context_endpoint_allows_the_owner_in_drafting_and_refuses_a_reviewer(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $document = $f['document'];
        $version = $f['draft'];
        $content = 'pdf-edit-bytes';
        $file = $version->files()->create([
            'original_filename' => 'draft.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => strlen($content),
            'sha256' => hash('sha256', $content),
            'uploaded_by_user_id' => $f['owner']->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, $content);

        config(['document_preview.editor_provider' => 'none']);

        // The Owner in Drafting gets the download block; fonts stay empty for a PDF.
        $ownerContext = $this->actingAs($f['owner'])->getJson('/api/document-files/'.$file->id.'/context');
        $ownerContext->assertOk()->assertJsonFragment(['can_download_for_edit' => true]);
        $this->assertSame([], $ownerContext->json('detected_fonts'));

        // The Reviewer never gets the context, so the block stays hidden.
        $this->actingAs($f['reviewer'])
            ->getJson('/api/document-files/'.$file->id.'/context')
            ->assertForbidden();
    }

    public function test_context_route_reports_can_download_and_fonts_for_docx(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        // Use a minimal DOCX in storage so the font reader returns real fonts.
        $zip = new \ZipArchive();
        $docxPath = sys_get_temp_dir().'/sample-fonts-'.uniqid().'.docx';
        $zip->open($docxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial"/><w:sz w:val="22"/></w:rPr><w:t>Arial 11 sample text</w:t></w:r></w:p></w:body></w:document>');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->close();

        $fileName = basename($docxPath);
        $fileContent = file_get_contents($docxPath);
        $file = $version->files()->create([
            'original_filename' => $fileName,
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/'.$fileName,
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => strlen($fileContent),
            'sha256' => hash('sha256', $fileContent),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, $fileContent);

        config(['document_preview.editor_provider' => 'none']);

        $response = $this->actingAs($owner)->getJson('/api/document-files/'.$file->id.'/context');
        $response->assertOk()->assertJsonFragment(['can_download_for_edit' => true]);

        $fonts = $response->json('detected_fonts');
        $this->assertIsArray($fonts);
        $this->assertNotEmpty($fonts);

        @unlink($docxPath);
    }

    public function test_context_route_reports_fonts_for_docx_in_storage(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $docxPath = $this->sampleDocxPath();
        if (! file_exists($docxPath)) {
            $this->markTestSkipped('The sample DOCX fixture is missing.');
        }

        $fileName = basename($docxPath);
        $fileContent = file_get_contents($docxPath);
        $file = $version->files()->create([
            'original_filename' => $fileName,
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/'.$fileName,
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => strlen($fileContent),
            'sha256' => hash('sha256', $fileContent),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, $fileContent);

        config(['document_preview.editor_provider' => 'none']);

        $response = $this->actingAs($owner)->getJson('/api/document-files/'.$file->id.'/context');
        $response->assertOk()->assertJsonFragment(['can_download_for_edit' => true]);

        $fonts = $response->json('detected_fonts');
        $this->assertIsArray($fonts);
        $this->assertContains('Arial 11', $fonts);
    }

    public function test_context_route_refuses_non_owner_and_non_docx(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $outsider = $this->user('outsider@example.test');
        $document = $f['document'];
        $version = $f['draft'];

        foreach ([
            ['filename' => 'draft.docx', 'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            ['filename' => 'draft.pdf', 'media_type' => 'application/pdf'],
        ] as $fileSpec) {
            $file = $version->files()->create([
                'original_filename' => $fileSpec['filename'],
                'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/'.$fileSpec['filename'],
                'media_type' => $fileSpec['media_type'],
                'byte_size' => 4,
                'sha256' => hash('sha256', $fileSpec['filename']),
                'uploaded_by_user_id' => $f['owner']->id,
                'uploaded_at' => now(),
                'is_current' => true,
            ]);
            Storage::disk('local')->put($file->storage_key, 'content');

            config(['document_preview.editor_provider' => 'none']);

            $this->actingAs($outsider)
                ->get('/api/document-files/'.$file->id.'/context')
                ->assertForbidden();
        }
    }

    public function test_context_detected_fonts_read_only_readonly_from_docx_in_storage(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $docxPath = $this->sampleDocxPath();
        $fileName = basename($docxPath);
        $fileContent = file_get_contents($docxPath);
        $file = $version->files()->create([
            'original_filename' => $fileName,
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/'.$fileName,
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => strlen($fileContent),
            'sha256' => hash('sha256', $fileContent),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, $fileContent);

        config(['document_preview.editor_provider' => 'none']);

        $response = $this->actingAs($owner)->getJson('/api/document-files/'.$file->id.'/context');
        $response->assertOk();

        $fonts = $response->json('detected_fonts');
        $this->assertContains('Arial 11', $fonts);
    }

    /** The exact bytes the response sends, streamed the way the server does. */
    private function servedBody(\Illuminate\Testing\TestResponse $response): string
    {
        ob_start();
        $response->baseResponse->sendContent();

        return (string) ob_get_clean();
    }

    private function sampleDocxPath(): string
    {
        return __DIR__.'/../../local-demo/samples/SAMPLE-TRAINING-ONLY.docx';
    }

    public function test_download_route_refuses_reviewer_kmt_mcc_in_any_status(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $document = $f['document'];
        $version = $f['draft'];
        $file = $version->files()->create([
            'original_filename' => 'draft.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $f['owner']->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        config(['document_preview.editor_provider' => 'none']);

        foreach ([$f['reviewer'], $f['kmt'], $f['mcc']] as $actor) {
            $this->actingAs($actor)
                ->get('/api/document-files/'.$file->id.'/download')
                ->assertForbidden();
        }
    }

    public function test_download_route_refuses_when_provider_not_none(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];
        $file = $version->files()->create([
            'original_filename' => 'draft.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        config(['document_preview.editor_provider' => 'onlyoffice']);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/download')
            ->assertForbidden();
    }

    public function test_download_does_not_change_file_or_hash(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];
        $file = $version->files()->create([
            'original_filename' => 'unchanged.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/unchanged.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'unchanged'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'unchanged');

        config(['document_preview.editor_provider' => 'none']);

        $beforeSha = $file->sha256;
        $beforeSize = $file->byte_size;

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/download')
            ->assertOk();

        $file->refresh();
        $this->assertSame($beforeSha, $file->sha256);
        $this->assertSame($beforeSize, $file->byte_size);
    }

    public function test_download_audit_event_written_and_file_unchanged(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];
        $file = $version->files()->create([
            'original_filename' => 'audit.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/audit.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'audit'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'audit');

        config(['document_preview.editor_provider' => 'none']);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/download')
            ->assertOk();

        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'document.downloaded_for_edit',
            'document_id' => $document->id,
            'actor_user_id' => $owner->id,
        ]);

        $file->refresh();
        $this->assertSame(hash('sha256', 'audit'), $file->sha256);
    }

    public function test_policy_canDownloadRegistered_kmt_on_released_and_superseded_only(): void
    {
        $f = $this->fixture();
        $policy = app(DocumentPermissionPolicy::class);

        $superseded = $f['registered']->document->versions()->create([
            'sequence_no' => 2,
            'status' => 'superseded',
            'created_by_user_id' => $f['owner']->id,
        ]);

        // D-088: KMT (document.release.registered) downloads registered stages.
        $this->assertTrue($policy->canDownloadRegistered($f['kmt'], $f['registered']));
        $this->assertTrue($policy->canDownloadRegistered($f['kmt'], $superseded));

        // Not before registration, and not for Owner, Reviewer, or MCC.
        $this->assertFalse($policy->canDownloadRegistered($f['kmt'], $f['draft']));
        $this->assertFalse($policy->canDownloadRegistered($f['kmt'], $f['submitted']));
        $this->assertFalse($policy->canDownloadRegistered($f['owner'], $f['registered']));
        $this->assertFalse($policy->canDownloadRegistered($f['reviewer'], $f['registered']));
        $this->assertFalse($policy->canDownloadRegistered($f['mcc'], $f['registered']));
    }

    public function test_download_route_serves_kmt_registered_and_audits(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $version = $f['registered'];
        $document = $version->document;
        $fileContent = 'released';
        $fileSha = hash('sha256', $fileContent);
        $file = $version->files()->create([
            'original_filename' => 'released.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/released.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => strlen($fileContent),
            'sha256' => $fileSha,
            'uploaded_by_user_id' => $f['owner']->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, $fileContent);

        // The registered download does not depend on the editor provider.
        config(['document_preview.editor_provider' => 'onlyoffice']);

        $response = $this->actingAs($f['kmt'])->get('/api/document-files/'.$file->id.'/download');
        $response->assertOk()
            ->assertHeader('Content-Type', 'application/octet-stream')
            ->assertHeader('Content-Disposition', 'attachment; filename=released.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($fileSha, hash('sha256', $this->servedBody($response)));

        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'document.downloaded_registered',
            'document_id' => $document->id,
            'actor_user_id' => $f['kmt']->id,
            'target_type' => 'document_file',
            'target_id' => $file->id,
        ]);

        // Owner and Reviewer still cannot download the registered file.
        $this->actingAs($f['owner'])->get('/api/document-files/'.$file->id.'/download')->assertForbidden();
        $this->actingAs($f['reviewer'])->get('/api/document-files/'.$file->id.'/download')->assertForbidden();
    }

    public function test_context_reports_can_download_registered_for_kmt(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $version = $f['registered'];
        $document = $version->document;
        $file = $version->files()->create([
            'original_filename' => 'released.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/released.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 8,
            'sha256' => hash('sha256', 'released'),
            'uploaded_by_user_id' => $f['owner']->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'released');

        config(['document_preview.editor_provider' => 'none']);

        $this->actingAs($f['kmt'])->getJson('/api/document-files/'.$file->id.'/context')
            ->assertOk()
            ->assertJsonFragment(['can_download_registered' => true, 'can_download_for_edit' => false]);

        $this->actingAs($f['reviewer'])->getJson('/api/document-files/'.$file->id.'/context')
            ->assertForbidden();
    }
}