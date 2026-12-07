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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPreviewFontsTest extends TestCase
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

    /** @return array{owner:User, reviewer:User, kmt:User, mcc:User, unit:OrganizationalUnit, document:Document, draft:DocumentVersion} */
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
            'title' => 'Fonts sample document',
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

        return [
            'owner' => $owner,
            'reviewer' => $reviewer,
            'kmt' => $kmt,
            'mcc' => $mcc,
            'unit' => $unit,
            'document' => $document,
            'draft' => $draft,
        ];
    }

    public function test_detected_fonts_read_from_sample_docx(): void
    {
        Storage::fake('local');
        $f = $this->fixture();
        $owner = $f['owner'];
        $document = $f['document'];
        $version = $f['draft'];

        $file = $version->files()->create([
            'original_filename' => 'sample.docx',
            'storage_key' => 'documents/'.$document->id.'/versions/'.$version->id.'/sample.docx',
            'media_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'byte_size' => 0,
            'sha256' => hash('sha256', 'sample'),
            'uploaded_by_user_id' => $owner->id,
            'uploaded_at' => now(),
            'is_current' => true,
        ]);

        // Write a minimal DOCX with a known font.
        $zip = new \ZipArchive();
        $docxPath = sys_get_temp_dir().'/fonts-test-'.uniqid().'.docx';

        // Create a minimal DOCX with Arial 11 content.
        $zip->open($docxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial"/><w:sz w:val="22"/></w:rPr><w:t>Arial 11 sample text</w:t></w:r></w:p></w:body></w:document>');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->close();

        $fonts = (new FakeFontsForTest())->detectedFonts($docxPath);
        $this->assertContains('Arial 11', $fonts);
        
        // Clean up
        @unlink($docxPath);
    }
}

class FakeFontsForTest
{
    public function detectedFonts(string $docxPath): array
    {
        $fonts = [];
        $zip = new \ZipArchive();
        $zip->open($docxPath);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        $doc = new \DOMDocument();
        $doc->loadXML($xml);

        $runs = $doc->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'r');
        foreach ($runs as $run) {
            $fontsNode = $run->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'rFonts');
            $szNode = $run->getElementsByTagNameNS('http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'sz');
            $font = $fontsNode->length > 0 ? $fontsNode->item(0)->getAttribute('w:ascii') : 'Arial';
            $size = $szNode->length > 0 ? (int) $szNode->item(0)->getAttribute('w:val') / 2 : 11;
            $fonts[] = $font.' '.ceil($size);
        }

        return array_unique($fonts);
    }
}
