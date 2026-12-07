<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\DocumentVersion;
use App\Models\Institution;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DocumentPermissionPolicy;
use App\Services\DocumentPreviewConverter;
use App\Services\DocumentPreviewService;
use App\Services\LibreOfficePreviewConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPreviewWithLibreOfficeTest extends TestCase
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

    /** @return array{owner:User, reviewer:User, kmt:User, mcc:User, unit:OrganizationalUnit, document:Document, draft:DocumentVersion, submitted:DocumentVersion, registered:DocumentVersion} */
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
            'title' => 'LibreOffice preview document',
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
        $submitted = $document->versions()->create(['sequence_no' => 2, 'status' => 'submitted', 'workflow_step' => 'division_head_review', 'workflow_pass_no' => 1, 'created_by_user_id' => $owner->id]);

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
            'submitted' => $submitted,
            'registered' => $registered,
        ];
    }

    /** @return array{owner:User, document:Document, draft:DocumentVersion, version:DocumentVersion} */
    private function fixtureOwnerWithDraftPdf(): array
    {
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $pdfFile = $version->files()->create([
            'original_filename' => 'preview.pdf',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/preview.pdf',
            'media_type' => 'application/pdf',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'preview'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($pdfFile->storage_key, 'preview');

        return ['owner' => $owner, 'document' => $document, 'draft' => $f['draft'], 'version' => $version];
    }

    public function test_docx_preview_serves_pdf_to_authorized_user_and_refuses_unauthorized(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        // Use a fake converter for tests.
        $fake = new FakeConverter('PDF content for DOCX preview');
        $service = app(DocumentPreviewService::class);
        $service->setConverter($fake);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'document.viewed',
            'document_id' => $document->id,
        ]);
        $this->assertDatabaseHas('audit_events', [
            'event_type' => 'document.viewed',
            'document_id' => $document->id,
        ]);

        // The temp PDF must be deleted after serving.
        $this->assertFileDoesNotExist($fake->writtenPath);

        // Unauthorized user sees 403.
        $outsider = $this->user('outsider@example.test');
        $this->actingAs($outsider)
            ->get('/api/document-files/'.$file->id.'/preview')
            ->assertForbidden();
    }

    public function test_xlsx_preview_serves_pdf_to_authorized_user_and_refuses_unauthorized(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.xlsx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.xlsx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        $fake = new FakeConverter('PDF content for XLSX preview');
        $service = app(DocumentPreviewService::class);
        $service->setConverter($fake);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertFileDoesNotExist($fake->writtenPath);
    }

    public function test_docx_preview_returns_415_when_converter_unavailable(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        config(['document_preview.libreoffice_path' => '']);
        config(['document_preview.libreoffice_profile' => '']);
        config(['document_preview.temp_path' => '']);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview')
            ->assertStatus(415)
            ->assertJson(['message' => 'Preview not available yet.']);

        $this->assertDatabaseMissing('audit_events', [
            'event_type' => 'document.viewed',
            'document_id' => $document->id,
        ]);
    }

    public function test_preview_deletes_temp_pdf_after_serving(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        $tempDir = sys_get_temp_dir();
        $fake = new FakeConverter('PDF content', $tempDir);
        $service = app(DocumentPreviewService::class);
        $service->setConverter($fake);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview')
            ->assertOk();

        $this->assertFileDoesNotExist($fake->writtenPath);
    }

    public function test_preview_deletes_temp_pdf_on_failed_conversion(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        $tempDir = sys_get_temp_dir();
        $fake = new FailingFakeConverter($tempDir);
        $service = app(DocumentPreviewService::class);
        $service->setConverter($fake);

        $response = $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview');

        $response->assertStatus(415);
        $this->assertStringNotContainsString('%PDF', (string) $response->getContent());

        // The partial PDF the failed conversion wrote must be removed.
        $this->assertNotNull($fake->writtenPath);
        $this->assertFileDoesNotExist($fake->writtenPath);
    }

    public function test_source_file_and_hash_unchanged_after_preview(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'unchanged'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'unchanged');
        $beforeSha = $file->sha256;
        $beforeSize = $file->byte_size;

        $fake = new FakeConverter('PDF content');
        $service = app(DocumentPreviewService::class);
        $service->setConverter($fake);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview')
            ->assertOk();

        $file->refresh();
        $this->assertSame($beforeSha, $file->sha256);
        $this->assertSame($beforeSize, $file->byte_size);
    }

    public function test_missing_converter_returns_415_and_serves_nothing(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        config(['document_preview.libreoffice_path' => 'missing']);
        config(['document_preview.libreoffice_profile' => 'missing']);
        config(['document_preview.temp_path' => 'missing']);

        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview')
            ->assertStatus(415);

        $this->assertDatabaseMissing('audit_events', [
            'event_type' => 'document.viewed',
            'document_id' => $document->id,
        ]);
    }

    public function test_fake_converter_detected_fonts(): void
    {
        $fonts = (new FakeConverter('PDF content'))->detectedFonts();
        $this->assertIsArray($fonts);
        $this->assertCount(1, $fonts);
        $this->assertContains('Arial 11', $fonts);
    }

    public function test_temp_pdf_deleted_after_aborted_response(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        $tempDir = sys_get_temp_dir();
        $fake = new FakeConverter('PDF content', $tempDir);
        $service = app(DocumentPreviewService::class);
        $service->setConverter($fake);

        ob_start();
        $this->actingAs($owner)
            ->get('/api/document-files/'.$file->id.'/preview');
        $responseContent = ob_get_clean();

        // The temp PDF must be deleted even when the response is aborted.
        $this->assertFileDoesNotExist($fake->writtenPath);
    }

    public function test_conversion_timeout_returns_415_serves_nothing_and_leaves_no_temp_pdf(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        $tempDir = sys_get_temp_dir().'/preview-timeout-'.bin2hex(random_bytes(8));
        if (! mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            $this->markTestSkipped('The temp folder could not be created.');
        }
        config(['document_preview.temp_path' => $tempDir]);

        $timeoutConverter = new TimeoutFakeConverter($tempDir);
        app(DocumentPreviewService::class)->setConverter($timeoutConverter);

        $response = $this->actingAs($owner)->get('/api/document-files/'.$file->id.'/preview');

        $response->assertStatus(415)->assertJson(['message' => 'Preview not available yet.']);
        $this->assertStringNotContainsString('%PDF', (string) $response->getContent());

        $this->assertNotNull($timeoutConverter->writtenPath);
        $this->assertFileDoesNotExist($timeoutConverter->writtenPath);
        $this->assertSame([], $this->tempEntries($tempDir));

        $this->assertDatabaseMissing('audit_events', [
            'event_type' => 'document.viewed',
            'document_id' => $document->id,
        ]);

        rmdir($tempDir);
    }

    public function test_conversion_failure_returns_415_serves_nothing_and_leaves_no_temp_pdf(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'draft.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/draft.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 4,
            'sha256' => hash('sha256', 'draft'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);
        Storage::disk('local')->put($file->storage_key, 'draft');

        $tempDir = sys_get_temp_dir().'/preview-failure-'.bin2hex(random_bytes(8));
        if (! mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            $this->markTestSkipped('The temp folder could not be created.');
        }
        config(['document_preview.temp_path' => $tempDir]);

        $failureConverter = new FailingFakeConverter($tempDir);
        app(DocumentPreviewService::class)->setConverter($failureConverter);

        $response = $this->actingAs($owner)->get('/api/document-files/'.$file->id.'/preview');

        $response->assertStatus(415)->assertJson(['message' => 'Preview not available yet.']);
        $this->assertStringNotContainsString('%PDF', (string) $response->getContent());

        $this->assertNotNull($failureConverter->writtenPath);
        $this->assertFileDoesNotExist($failureConverter->writtenPath);
        $this->assertSame([], $this->tempEntries($tempDir));

        rmdir($tempDir);
    }

    /** @return list<string> */
    private function tempEntries(string $dir): array
    {
        return array_values(array_diff(scandir($dir) ?: [], ['.', '..']));
    }

    public function test_cleanup_removes_old_leftover_files_and_keeps_fresh(): void
    {
        $tempDir = sys_get_temp_dir().'/preview-cleanup-test-'.bin2hex(random_bytes(8));
        if (! mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            $this->markTestSkipped('The temp folder could not be created.');
        }

        $tempDirReal = realpath($tempDir);

        $now = time();
        $oldPath = $tempDirReal.'/old.pdf';
        $freshPath = $tempDirReal.'/fresh.pdf';

        $oldAge = 300;
        // Use a modification time well past the cutoff so the test is not
        // affected by a 1-second rounding gap between touch() and filectime().
        $oldMtimeTarget = $now - $oldAge - 10;
        touch($oldPath, $oldMtimeTarget);
        touch($freshPath, $now);

        config(['document_preview.temp_path' => $tempDirReal]);
        config(['document_preview.cleanup_old_seconds' => $oldAge]);
        Cache::forget(\App\Services\DocumentPreviewService::CLEANUP_CACHE_KEY);

        $service = new \App\Services\DocumentPreviewService(
            app(\App\Services\DocumentAuditService::class)
        );

        $deletedBefore = $service->cleanupOldTempFiles();

        $this->assertSame(1, $deletedBefore);
        $this->assertFileDoesNotExist($oldPath);
        $this->assertFileExists($freshPath);

        array_map('unlink', [$freshPath]);
        rmdir($tempDirReal);
    }

    public function test_cleanup_runs_at_most_once_per_five_minutes_across_requests(): void
    {
        $tempDir = sys_get_temp_dir().'/preview-throttle-test-'.bin2hex(random_bytes(8));
        if (! mkdir($tempDir, 0750, true) && ! is_dir($tempDir)) {
            $this->markTestSkipped('The temp folder could not be created.');
        }

        config(['document_preview.temp_path' => $tempDir]);
        config(['document_preview.cleanup_old_seconds' => 300]);
        Cache::forget(\App\Services\DocumentPreviewService::CLEANUP_CACHE_KEY);

        $oldPath = $tempDir.'/old.pdf';
        touch($oldPath, time() - 1000);

        // A fresh service instance stands in for a new request.
        $first = new \App\Services\DocumentPreviewService(app(\App\Services\DocumentAuditService::class));
        $this->assertSame(1, $first->cleanupOldTempFiles());

        // A leftover created after the scan must survive the throttled second run.
        $laterPath = $tempDir.'/later.pdf';
        touch($laterPath, time() - 1000);
        $second = new \App\Services\DocumentPreviewService(app(\App\Services\DocumentAuditService::class));
        $this->assertSame(0, $second->cleanupOldTempFiles());
        $this->assertFileExists($laterPath);

        // After the five-minute window a new request scans again.
        $this->travel(\App\Services\DocumentPreviewService::CLEANUP_INTERVAL_SECONDS + 1)->seconds();
        $third = new \App\Services\DocumentPreviewService(app(\App\Services\DocumentAuditService::class));
        $this->assertSame(1, $third->cleanupOldTempFiles());
        $this->assertFileDoesNotExist($laterPath);

        rmdir($tempDir);
    }
}

class FakeConverter implements DocumentPreviewConverter
{
    public string $writtenPath;
    private string $content;

    public function __construct(string $content, ?string $tempDir = null)
    {
        $this->content = $content;
        $this->tempDir = $tempDir ?? sys_get_temp_dir();
    }

    private ?string $tempDir = null;

    public function isAvailable(): bool
    {
        return true;
    }

    public function convert(string $sourcePath, string $tempDir): string
    {
        $name = bin2hex(random_bytes(16)).'.pdf';
        $this->writtenPath = $tempDir.'/'.$name;
        file_put_contents($this->writtenPath, $this->content);

        return $this->writtenPath;
    }

    public function detectedFonts(): array
    {
        return ['Arial 11'];
    }
}

class FailingFakeConverter implements DocumentPreviewConverter
{
    public string $writtenPath;

    public function __construct(?string $tempDir = null)
    {
        $this->tempDir = $tempDir ?? sys_get_temp_dir();
    }

    private ?string $tempDir = null;

    public function isAvailable(): bool
    {
        return true;
    }

    public function convert(string $sourcePath, string $tempDir): string
    {
        $name = bin2hex(random_bytes(16)).'.pdf';
        $this->writtenPath = $tempDir.'/'.$name;
        file_put_contents($this->writtenPath, 'temp');
        throw new \RuntimeException(self::FAILURE_MESSAGE);
    }

    public const FAILURE_MESSAGE = 'Conversion failed.';
}

class TimeoutFakeConverter implements DocumentPreviewConverter
{
    public string $writtenPath;

    public function __construct(?string $tempDir = null)
    {
        $this->tempDir = $tempDir ?? sys_get_temp_dir();
    }

    private ?string $tempDir = null;

    public function isAvailable(): bool
    {
        return true;
    }

    public function convert(string $sourcePath, string $tempDir): string
    {
        $name = bin2hex(random_bytes(16)).'.pdf';
        $this->writtenPath = $tempDir.'/'.$name;
        file_put_contents($this->writtenPath, 'temp');

        // Simulate the converter aborting because the conversion timed out.
        throw new \RuntimeException(self::TIMEOUT_MESSAGE);
    }

    public const TIMEOUT_MESSAGE = 'Conversion timed out.';
}
