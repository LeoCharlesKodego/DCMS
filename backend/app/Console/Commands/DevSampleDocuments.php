<?php

namespace App\Console\Commands;

use App\Models\AuditEvent;
use App\Models\Document;
use App\Models\DocumentCodeComponent;
use App\Models\DocumentDistribution;
use App\Models\DocumentFile;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\DistributionRecipient;
use App\Models\DistributionTarget;
use App\Models\MasterCodeRegisterEntry;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\SubmissionValidationRun;
use App\Models\User;
use App\Models\DocumentWorkflowDecision;
use App\Services\DocumentAuditService;
use App\Services\DocumentCodeNumberingService;
use App\Services\DocumentDistributionService;
use App\Services\DocumentLifecycleService;
use App\Services\DocumentVersionStorageService;
use App\Services\DocumentWorkflowService;
use Database\Seeders\LocalPhase8DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Builds clearly fictional sample documents across the lifecycle in the
 * disposable local SQLite database so the interface and browser tests have
 * realistic records to work with. It refuses production and never runs from
 * DatabaseSeeder.
 */
class DevSampleDocuments extends Command
{
    protected $signature = 'dcms:dev-sample-documents';

    protected $description = 'Create fictional sample documents across lifecycle states in the local SQLite development database';

    private const TITLE_PREFIX = 'Sample — ';

    public function handle(
        DocumentAuditService $audit,
        DocumentCodeNumberingService $numbering,
        DocumentVersionStorageService $storage,
        DocumentLifecycleService $lifecycle,
        DocumentWorkflowService $workflow,
        DocumentDistributionService $distributions,
    ): int {
        if (app()->environment('production')) {
            $this->components->error('Refused: this command only writes fictional sample data outside production.');

            return self::FAILURE;
        }

        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->components->error('Refused: this command only writes to the local SQLite development database.');

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => LocalPhase8DemoSeeder::class, '--force' => true]);

        $this->removePreviousSamples();

        $unitId = (int) OrganizationalUnit::query()->where('name', 'Sample Operations Unit')->value('id');
        $typeId = (int) DocumentType::query()->where('code', 'PROC')->value('id');
        $components = [
            'service_component_id' => (int) DocumentCodeComponent::query()->where('source_key', 'LOCAL-DEMO-SERVICE')->value('id'),
            'section_component_id' => (int) DocumentCodeComponent::query()->where('source_key', 'LOCAL-DEMO-SECTION')->value('id'),
            'unit_component_id' => null,
            'document_type_component_id' => (int) DocumentCodeComponent::query()->where('source_key', 'LOCAL-DEMO-DOCTYPE')->value('id'),
        ];

        $owner = User::query()->where('email', 'process.owner@example.test')->firstOrFail();
        $kmt = User::query()->where('email', 'kmt@example.test')->firstOrFail();
        $kmtRelease = User::query()->where('email', 'kmt.release@example.test')->firstOrFail();
        $divisionHead = User::query()->where('email', 'division.head@example.test')->firstOrFail();
        $mcc = User::query()->where('email', 'mcc@example.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff.recipient@example.test')->firstOrFail();

        $makeDocument = function (string $title) use ($audit, $owner, $typeId, $unitId): Document {
            $document = Document::query()->create([
                'document_type_id' => $typeId,
                'category_id' => null,
                'owner_user_id' => $owner->id,
                'owning_unit_id' => $unitId,
                'created_by_user_id' => $owner->id,
                'title' => self::TITLE_PREFIX.$title,
                'current_revision_label' => '1.0',
                'status' => 'pending_code',
                'retention_years' => 7,
                'remarks' => 'Fictional local sample data; not an institutional record.',
            ]);
            $audit->record('document', $document->id, $document, $owner, 'document.created', null, 'pending_code');

            return $document;
        };

        $assignCode = function (Document $document) use ($audit, $components, $kmt, $numbering): string {
            $numbering->assign($document, $kmt, $components, $audit);
            $document->refresh();

            return (string) $document->masterCodeRegisterEntry()->value('base_code');
        };

        $uploadDraft = function (Document $document, string $code, array $meta = []) use ($audit, $owner, $storage): DocumentVersion {
            $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dcms-sample-'.bin2hex(random_bytes(6)).'.pdf';
            file_put_contents($path, $this->fictionalPdf($code));
            try {
                $upload = new UploadedFile($path, $code.'.pdf', 'application/pdf', null, true);

                return $storage->createVersion($document, $owner, $meta, [$upload], $audit);
            } finally {
                @unlink($path);
            }
        };

        // 1. Awaiting an official code: only the assign-code form is available.
        $pendingCode = $makeDocument('Awaiting official code');

        // 2. Draft revision with a code and a checked file: replace/upload forms.
        $draft = $makeDocument('Draft procedure');
        $draftCode = $assignCode($draft);
        $draftVersion = $uploadDraft($draft, $draftCode);

        // 3. Returned by the Division Head: returned forms plus a resubmit path.
        // Created last because a returned document keeps its Reviewer reserved
        // until KMT receives the next pass (D-082), so it cannot share the one
        // seeded Reviewer with the samples that are still moving.
        $returned = $makeDocument('Returned procedure');
        $returnedCode = $assignCode($returned);
        $returnedVersion = $uploadDraft($returned, $returnedCode);

        // 4. Released with an exact-version distribution requiring acknowledgment.
        $released = $makeDocument('Released procedure');
        $releasedCode = $assignCode($released);
        $releasedVersion = $uploadDraft($released, $releasedCode);
        $releasedVersion = $lifecycle->act($releasedVersion, $owner, 'submit', ['reviewer_id' => $divisionHead->id]);
        $workflow->recordDecision($releasedVersion, $divisionHead, 'reviewed', 'Sample: fictional Division Head review recorded.');
        $workflow->recordDecision($releasedVersion, $kmt, 'verified', 'Sample: fictional submission checks reviewed.');
        $workflow->recordDecision($releasedVersion, $mcc, 'approved', 'Sample: fictional final approval recorded.');
        $releasedVersion = $lifecycle->act($releasedVersion->refresh(), $kmtRelease, 'register', [
            'effective_date' => now()->toDateString(),
            'retention_years' => 7,
            'next_review_date' => now()->addYears(3)->toDateString(),
        ]);
        $distributions->issue($releasedVersion->refresh(), $kmtRelease, [
            'targets' => [['target_type' => 'user', 'target_id' => $staff->id]],
            'acknowledgment_required' => true,
            'due_at' => now()->addDays(7)->toDateString(),
        ]);

        // 5. Awaiting registration behind a released version whose stored label is
        // not Major.Minor, so the registration form can exercise the explicit-label
        // validation path. Source labels are preserved, never rewritten.
        $legacy = $makeDocument('Legacy label procedure');
        $legacyCode = $assignCode($legacy);
        $legacyReleased = $uploadDraft($legacy, $legacyCode);
        $legacyReleased->update([
            'revision_label' => 'A',
            'revision_kind' => null,
            'version_code' => $legacyCode.' Rev A',
            'status' => 'released',
            'effective_date' => now()->subYear()->toDateString(),
            'next_review_date' => now()->addYears(2)->toDateString(),
        ]);
        $legacy->update([
            'status' => 'active',
            'current_revision_label' => 'A',
            'effective_date' => now()->subYear()->toDateString(),
            'next_review_date' => now()->addYears(2)->toDateString(),
        ]);
        $audit->record('document_version', $legacyReleased->id, $legacy, $kmtRelease, 'version.registered', 'draft', 'released');
        $legacyNext = $uploadDraft($legacy, $legacyCode, ['change_summary' => 'Sample: fictional revision behind a source label.']);
        $legacyNext = $lifecycle->act($legacyNext, $owner, 'submit', ['reviewer_id' => $divisionHead->id]);
        $workflow->recordDecision($legacyNext, $divisionHead, 'reviewed', 'Sample: fictional Division Head review recorded.');
        $workflow->recordDecision($legacyNext, $kmt, 'verified', 'Sample: fictional submission checks reviewed.');
        $workflow->recordDecision($legacyNext, $mcc, 'approved', 'Sample: fictional final approval recorded.');

        // 3 (continued). Return last so the reserved Reviewer is not reused above.
        $returnedVersion = $lifecycle->act($returnedVersion, $owner, 'submit', ['reviewer_id' => $divisionHead->id]);
        $workflow->recordDecision(
            $returnedVersion,
            $divisionHead,
            'returned_for_revision',
            'Sample: fictional submission returned so the correction form can be exercised.',
        );

        $this->grantLocalOwnerScope($unitId);

        $this->table(['Sample document', 'Code', 'Status'], [
            [$pendingCode->title, 'Awaiting code', $pendingCode->status],
            [$draft->title, (string) $draft->fresh()->masterCodeRegisterEntry()->value('base_code'), (string) $draftVersion->fresh()->status],
            [$returned->title, (string) $returned->fresh()->masterCodeRegisterEntry()->value('base_code'), (string) $returnedVersion->fresh()->status],
            [$released->title, (string) $released->fresh()->masterCodeRegisterEntry()->value('base_code'), (string) $releasedVersion->fresh()->status],
            [$legacy->title, $legacyCode, (string) $legacyNext->fresh()->status],
        ]);
        $this->line('Fictional sample documents only. They live in database/local-dev.sqlite and are never seeded in production.');

        return self::SUCCESS;
    }

    /**
     * Give the disposable local sign-in account a Process Owner scope so the
     * upload, replace, and submit forms can be exercised locally.
     */
    private function grantLocalOwnerScope(int $unitId): void
    {
        $email = mb_strtolower(trim((string) (getenv('DCMS_DEV_EMAIL') ?: '')), 'UTF-8');
        if ($email === '') {
            return;
        }

        $user = User::query()->where('email', $email)->first();
        $role = Role::query()->where('code', 'PROCESS_OWNER')->first();
        if (! $user || ! $role) {
            return;
        }

        $user->roleAssignments()->updateOrCreate(
            ['role_id' => $role->id],
            [
                'organizational_unit_id' => $unitId,
                'work_scope' => 'Local sample documents',
                'valid_from' => now()->toDateString(),
                'valid_until' => null,
            ],
        );
    }

    private function removePreviousSamples(): void
    {
        $ids = Document::query()->where('title', 'like', self::TITLE_PREFIX.'%')->pluck('id')->all();
        if ($ids === []) {
            return;
        }

        $versions = DocumentVersion::query()->whereIn('document_id', $ids)->pluck('id')->all();
        $files = DocumentFile::query()->whereIn('document_version_id', $versions)->pluck('id')->all();
        $distributions = DocumentDistribution::query()->whereIn('document_version_id', $versions)->pluck('id')->all();
        $recipients = DistributionRecipient::query()->whereIn('document_distribution_id', $distributions)->pluck('id')->all();

        DB::table('distribution_recipient_sources')->whereIn('distribution_recipient_id', $recipients)->delete();
        DB::table('user_notifications')->where('target_type', 'distribution_recipient')->whereIn('target_id', $recipients)->delete();
        DistributionRecipient::query()->whereIn('id', $recipients)->delete();
        DistributionTarget::query()->whereIn('document_distribution_id', $distributions)->delete();
        DocumentDistribution::query()->whereIn('id', $distributions)->delete();
        DocumentWorkflowDecision::query()->whereIn('document_version_id', $versions)->delete();
        SubmissionValidationRun::query()->whereIn('document_file_id', $files)->delete();
        DocumentFile::query()->whereIn('id', $files)->delete();
        DocumentVersion::query()->whereIn('id', $versions)->delete();
        MasterCodeRegisterEntry::query()->whereIn('document_id', $ids)->delete();
        AuditEvent::query()->whereIn('document_id', $ids)->delete();
        Document::query()->whereIn('id', $ids)->delete();

        foreach ($ids as $id) {
            Storage::disk('local')->deleteDirectory('documents/'.$id);
        }
    }

    /** Builds a minimal, valid PDF whose only extractable text is one code. */
    private function fictionalPdf(string $code): string
    {
        $stream = 'BT /F1 12 Tf 72 720 Td (Fictional local sample procedure '.$code.') Tj ET';

        return implode("\n", [
            '%PDF-1.4',
            '1 0 obj',
            '<< /Type /Catalog /Pages 2 0 R >>',
            'endobj',
            '2 0 obj',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            'endobj',
            '3 0 obj',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            'endobj',
            '4 0 obj',
            '<< /Length '.strlen($stream).' >>',
            'stream',
            $stream,
            'endstream',
            'endobj',
            '5 0 obj',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            'endobj',
            'trailer',
            '<< /Root 1 0 R /Size 6 >>',
            '%%EOF',
            '',
        ]);
    }
}
