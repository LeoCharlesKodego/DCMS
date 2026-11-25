<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Institution;
use App\Models\SubmissionValidationRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentLifecycleService
{
    public function __construct(
        private readonly AuthorizationService $authorization,
        private readonly DocumentAuditService $audit,
        private readonly DocumentWorkflowService $workflow,
        private readonly SubmissionValidationService $validation,
    ) {}

    /**
     * The lifecycle exposes submission, the effective-date handshake that follows
     * final approval, and release. Review, verification and approval decisions are
     * recorded through the fixed workflow.
     *
     * @return list<string>
     */
    public function availableActions(DocumentVersion $version, User $actor): array
    {
        $version->loadMissing('document.masterCodeRegisterEntry.documentTypeComponent');
        $document = $version->document;
        $unitId = (int) $document->owning_unit_id;
        $code = $document->masterCodeRegisterEntry?->documentTypeComponent?->code;
        $actions = [];

        if (in_array($version->status, ['draft', 'returned_for_revision'], true)
            && $code !== null
            && $this->authorization->allows($actor, 'document.create_revise', $unitId)
            && $this->submissionChecksClear($version)) {
            $actions[] = 'submit';
        }
        if ($version->status === 'approved') {
            if (! $version->proposed_effective_date
                && ! $version->effective_date
                && $this->authorization->allows($actor, 'document.create_revise', $unitId)) {
                $actions[] = 'propose_effective_date';
            }
            if ($version->proposed_effective_date
                && ! $version->effective_date
                && $this->authorization->allows($actor, 'document.release.registered')) {
                $actions[] = 'confirm_effective_date';
            }
        }
        if (in_array($version->status, ['approved', 'scheduled'], true)
            && $version->effective_date
            && $version->effective_date->format('Y-m-d') <= Institution::localDate()
            && $this->authorization->allows($actor, 'document.release.registered')) {
            $actions[] = 'release';
        }

        return $actions;
    }

    private function submissionChecksClear(DocumentVersion $version): bool
    {
        $files = $version->files()->where('is_current', true)->get();
        if ($files->isEmpty()) {
            return false;
        }
        foreach ($files as $file) {
            $run = SubmissionValidationRun::query()->where('document_file_id', $file->id)->latest('run_number')->first();
            if (! $run || $run->status === 'blocked') {
                return false;
            }
            if (collect($run->findings)->contains(function ($finding) {
                if (in_array($finding['result'] ?? '', ['pending', 'block'], true)) {
                    return true;
                }

                return in_array($finding['rule'] ?? '', ['assigned_code_match', 'code_format'], true) && ($finding['result'] ?? '') !== 'pass';
            })) {
                return false;
            }
        }

        return true;
    }

    public function statusNote(DocumentVersion $version): ?string
    {
        $version->loadMissing('document.masterCodeRegisterEntry.documentTypeComponent');
        $code = $version->document->masterCodeRegisterEntry?->documentTypeComponent?->code;

        if (in_array($version->status, ['draft', 'returned_for_revision'], true) && $code === null) {
            return 'KMT must assign an official code before this version can be submitted.';
        }
        if ($version->status === 'submitted') {
            return 'Awaiting Division: Review by the Division Head who owns this document.';
        }
        if ($version->status === 'in_review') {
            return 'Awaiting KMT: Format Review.';
        }
        if ($version->status === 'ready_for_approval') {
            return 'Awaiting MCC: Approval.';
        }
        if ($version->status === 'approved' && ! $version->proposed_effective_date && ! $version->effective_date) {
            return 'The Process Owner must propose an effective date for KMT to confirm before release.';
        }
        if ($version->status === 'approved' && $version->proposed_effective_date && ! $version->effective_date) {
            return 'Awaiting KMT confirmation of the Process Owner proposed effective date.';
        }
        if (in_array($version->status, ['approved', 'scheduled'], true) && ! $version->effective_date) {
            return 'KMT must confirm the proposed effective date before KMT: Registration and Archiving.';
        }
        if ($version->status === 'scheduled' && $version->effective_date?->format('Y-m-d') > Institution::localDate()) {
            return 'KMT can register and archive this version on or after its effective date.';
        }

        return null;
    }

    public function act(DocumentVersion $version, User $actor, string $action, ?string $reason = null, ?string $effectiveDate = null): DocumentVersion
    {
        return DB::transaction(function () use ($version, $actor, $action, $reason, $effectiveDate): DocumentVersion {
            $lockedVersion = DocumentVersion::query()->whereKey($version->id)->lockForUpdate()->firstOrFail();
            $document = Document::query()
                ->with('masterCodeRegisterEntry.documentTypeComponent')
                ->whereKey($lockedVersion->document_id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedVersion->setRelation('document', $document);

            if ($action === 'submit') {
                foreach ($lockedVersion->files()->where('is_current', true)->get() as $file) {
                    $this->validation->validate($file, $actor);
                }
            }

            abort_unless(in_array($action, $this->availableActions($lockedVersion, $actor), true), 403, 'This action is not authorized for your active role or the current document state.');

            if (in_array($action, ['propose_effective_date', 'confirm_effective_date'], true)) {
                if (! $effectiveDate) {
                    throw ValidationException::withMessages(['effective_date' => 'An effective date is required.']);
                }
                if ($action === 'propose_effective_date' && $lockedVersion->proposed_effective_date) {
                    throw ValidationException::withMessages(['effective_date' => 'A proposed date already exists for this version.']);
                }
                if ($action === 'propose_effective_date') {
                    $lockedVersion->update(['proposed_effective_date' => $effectiveDate]);
                    $this->audit->record('document_version', $lockedVersion->id, $document, $actor, 'version.effective_date_proposed', null, $effectiveDate);

                    return $lockedVersion->refresh();
                }

                abort_unless($lockedVersion->proposed_effective_date?->format('Y-m-d') === $effectiveDate, 422, 'KMT must confirm the date proposed by the Process Owner.');
                $nextStatus = $effectiveDate > Institution::localDate() ? 'scheduled' : 'approved';
                $lockedVersion->update([
                    'effective_date' => $effectiveDate,
                    'status' => $nextStatus,
                ]);
                $this->audit->record('document_version', $lockedVersion->id, $document, $actor, 'version.effective_date_confirmed', null, $effectiveDate);
                if ($nextStatus === 'scheduled') {
                    $this->audit->record('document_version', $lockedVersion->id, $document, $actor, 'version.scheduled', 'approved', 'scheduled');
                }

                return $lockedVersion->refresh();
            }

            [$nextState, $eventType] = match ($action) {
                'submit' => ['submitted', 'version.submitted'],
                'release' => ['released', 'version.released'],
            };

            $previousState = $lockedVersion->status;
            $lockedVersion->update(['status' => $nextState]);
            $this->audit->record('document_version', $lockedVersion->id, $document, $actor, $eventType, $previousState, $nextState, $reason);

            if ($action === 'submit') {
                $this->workflow->begin($lockedVersion, $document, $actor);
            }

            if ($action === 'release') {
                $this->workflow->recordRelease($lockedVersion, $document, $actor, $reason);

                $previouslyReleased = DocumentVersion::query()
                    ->where('document_id', $document->id)
                    ->where('id', '<>', $lockedVersion->id)
                    ->where('status', 'released')
                    ->lockForUpdate()
                    ->get();

                foreach ($previouslyReleased as $priorVersion) {
                    $priorVersion->update(['status' => 'superseded']);
                    $this->audit->record('document_version', $priorVersion->id, $document, $actor, 'version.superseded', 'released', 'superseded', 'Superseded when the next version was released.');
                }

                $previousDocumentState = $document->status;
                $document->update(['status' => 'active', 'effective_date' => $lockedVersion->effective_date]);
                $this->audit->record('document', $document->id, $document, $actor, 'document.activated', $previousDocumentState, 'active');
            }

            return $lockedVersion->refresh();
        });
    }
}
