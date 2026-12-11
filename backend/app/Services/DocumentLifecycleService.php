<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Institution;
use App\Models\OrganizationalUnit;
use App\Models\SubmissionValidationRun;
use App\Models\User;
use Illuminate\Database\QueryException;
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
     * The lifecycle exposes submission at step 1 and registration at step 5.
     * Review, verification and approval decisions are recorded through the fixed
     * workflow. Rev/version assignment happens only at registration (D-042).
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
            && $version->workflow_step === null
            && $code !== null
            && $this->authorization->allows($actor, 'document.create_revise', $unitId)
            && $this->submissionChecksClear($version)) {
            // Offer the submit form even when no reviewer is free: the form shows
            // the unavailable state ("No Reviewer available") and the submit
            // endpoint refuses it, unless the committee may submit directly to MCC.
            $actions[] = 'submit';
        }
        if ($version->status === 'approved'
            && $version->workflow_step === DocumentWorkflowService::STEP_KMT_REGISTRATION
            && $this->authorization->allows($actor, 'document.release.registered')) {
            $actions[] = 'register';
        }
        if (in_array($version->status, ['released', 'superseded'], true)
            && $this->authorization->allows($actor, 'document.release.registered')) {
            // KMT may download (or print) registered versions from the register (D-088).
            $actions[] = 'download';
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
            return 'Awaiting Reviewer: Review by the Reviewer who owns this document.';
        }
        if ($version->status === 'in_review') {
            return 'Awaiting KMT: Format Review.';
        }
        if ($version->status === 'ready_for_approval') {
            return 'Awaiting MCC: Approval.';
        }
        if ($version->status === 'approved') {
            return 'Awaiting KMT: Registration and Archiving. The Rev label is assigned when KMT registers the version.';
        }
        if ($version->status === 'released' && $version->effective_date?->format('Y-m-d') > Institution::localDate()) {
            return 'Registered. Effective from '.$version->effective_date->format('Y-m-d').'.';
        }

        return null;
    }

    /**
     * @param array{reason?: string|null, effective_date?: string|null, retention_years?: int|string|null, next_review_date?: string|null, revision_kind?: string|null, revision_label?: string|null, supersession_remark?: string|null, supersession_remark_date?: string|null} $input
     */
    public function act(DocumentVersion $version, User $actor, string $action, array $input = []): DocumentVersion
    {
        try {
            return DB::transaction(function () use ($version, $actor, $action, $input): DocumentVersion {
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

                if ($action === 'register') {
                    // A missing permission is 403; a document that is not waiting at
                    // step 5 is a state conflict (422), never a skipped transition.
                    abort_unless($this->authorization->allows($actor, 'document.release.registered'), 403, 'Only KMT: Registration and Archiving may register a document.');
                    if ($lockedVersion->status !== 'approved' || $lockedVersion->workflow_step !== DocumentWorkflowService::STEP_KMT_REGISTRATION) {
                        throw ValidationException::withMessages([
                            'action' => 'This document is not at KMT: Registration and Archiving, so it cannot be registered. A corrected document must restart at Division: Review.',
                        ]);
                    }
                } else {
                    abort_unless(in_array($action, $this->availableActions($lockedVersion, $actor), true), 403, 'This action is not authorized for your active role or the current document state.');
                }

                if ($action === 'submit') {
                    $previousState = $lockedVersion->status;
                    $reviewerId = $input['reviewer_id'] ?? null;

                    if ($reviewerId === null) {
                        // No reviewer chosen: only allowed when the owning committee
                        // has "May submit directly to MCC" enabled (Q3 exception).
                        $unitId = (int) $document->owning_unit_id;
                        $committee = OrganizationalUnit::query()->whereKey($unitId)->first();
                        abort_unless($committee?->direct_to_mcc === true, 422, 'Choose a reviewer before submitting. The reviewer is busy until the document is forwarded to KMT, or enable "May submit directly to MCC" on this committee.');
                    }

                    // begin() writes the submitted state and opens pass 1 at step 2.
                    $this->workflow->begin($lockedVersion, $document, $actor, $reviewerId);
                    $this->audit->record('document_version', $lockedVersion->id, $document, $actor, 'version.submitted', $previousState, 'submitted', $input['reason'] ?? null);

                    return $lockedVersion->refresh();
                }

                return $this->registerLocked($lockedVersion, $document, $actor, $input);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw ValidationException::withMessages([
                    'revision_label' => 'Another version of this document already uses that revision label. Refresh the document and register again.',
                ]);
            }

            throw $exception;
        }
    }

    /**
     * Step 5: one transaction assigns the Rev label and version code, records the
     * registration identity, effective date, retention and next review date, and
     * supersedes the prior release.
     *
     * @param array<string, mixed> $input
     */
    private function registerLocked(DocumentVersion $version, Document $document, User $actor, array $input): DocumentVersion
    {
        abort_unless($version->workflow_step === DocumentWorkflowService::STEP_KMT_REGISTRATION, 409, 'This version is not awaiting KMT registration.');
        abort_unless($version->status === 'approved', 409, 'Only an approved version can be registered.');

        $baseCode = $document->masterCodeRegisterEntry?->base_code;
        if ($baseCode === null) {
            throw ValidationException::withMessages(['document' => 'KMT must assign the official code before this version can be registered.']);
        }

        $effectiveDate = $this->dateValue($input['effective_date'] ?? null, 'effective_date')
            ?? Institution::localDate();

        $retention = $input['retention_years'] ?? null;
        if ($retention === null || $retention === '') {
            throw ValidationException::withMessages(['retention_years' => 'Enter the retention period in years before registering.']);
        }
        if (! is_numeric($retention) || (int) $retention < 0 || (int) $retention > 65535) {
            throw ValidationException::withMessages(['retention_years' => 'The retention period must be a whole number of years between 0 and 65535.']);
        }

        $nextReview = $this->dateValue($input['next_review_date'] ?? null, 'next_review_date')
            ?? date('Y-m-d', strtotime($effectiveDate.' +3 years'));

        [$label, $kind] = $this->revisionLabel($version, $input);

        $priorReleased = DocumentVersion::query()
            ->where('document_id', $document->id)
            ->where('id', '<>', $version->id)
            ->where('status', 'released')
            ->orderByDesc('sequence_no')
            ->lockForUpdate()
            ->get();

        $remark = strtoupper(trim((string) ($input['supersession_remark'] ?? '')));
        if ($remark !== '' && ! in_array($remark, ['SF', 'SS'], true)) {
            throw ValidationException::withMessages(['supersession_remark' => 'Choose SF (Superseded-Reference) or SS (Superseded-Shredded), or leave it blank.']);
        }
        $remarkDate = $this->dateValue($input['supersession_remark_date'] ?? null, 'supersession_remark_date');

        $versionCode = $baseCode.' Rev '.$label;
        $previousVersionState = $version->status;

        $version->update([
            'revision_label' => $label,
            'revision_kind' => $kind,
            'version_code' => $versionCode,
            'status' => 'released',
            'effective_date' => $effectiveDate,
            'next_review_date' => $nextReview,
        ]);
        $this->workflow->recordRegistration($version, $document, $actor, $input['reason'] ?? null);
        $this->audit->record('document_version', $version->id, $document, $actor, 'version.registered', $previousVersionState, 'released', null, [
            'revision_label' => $label,
            'revision_kind' => $kind,
            'version_code' => $versionCode,
            'effective_date' => $effectiveDate,
            'registered_at' => now()->toISOString(),
            'superseded_at' => null,
            'next_review_date' => $nextReview,
            'retention_years' => (int) $retention,
        ]);

        foreach ($priorReleased as $priorVersion) {
            $isImmediatePredecessor = $priorVersion->id === $priorReleased->first()->id;
            $priorVersion->update([
                'status' => 'superseded',
                'superseded_at' => now(),
                'supersession_remark' => $isImmediatePredecessor && $remark !== '' ? $remark : $priorVersion->supersession_remark,
                'supersession_remark_date' => $isImmediatePredecessor && $remark !== '' ? ($remarkDate ?? Institution::localDate()) : $priorVersion->supersession_remark_date,
            ]);
            $this->audit->record('document_version', $priorVersion->id, $document, $actor, 'version.superseded', 'released', 'superseded', 'Superseded when the next version was registered.', [
                'superseded_by_version_id' => $version->id,
                'supersession_remark' => $isImmediatePredecessor ? $remark ?: null : null,
                'registered_at' => null,
                'effective_date' => null,
                'superseded_at' => now()->toISOString(),
            ]);
        }

        $previousDocumentState = $document->status;
        $document->update([
            'status' => 'active',
            'effective_date' => $effectiveDate,
            'next_review_date' => $nextReview,
            'retention_years' => (int) $retention,
            'current_revision_label' => $label,
            'registered_at' => now(),
            'registered_by_user_id' => $actor->id,
        ]);
        $this->audit->record('document', $document->id, $document, $actor, 'document.registered', $previousDocumentState, 'active', null, [
            'revision_label' => $label,
            'effective_date' => $effectiveDate,
            'registered_at' => now()->toISOString(),
            'superseded_at' => null,
            'supersession_remark' => $remark ?: null,
        ]);

        return $version->refresh();
    }

    /**
     * System administrator action (D-087): release or reassign a Reviewer who can
     * no longer act because the account was deactivated or removed from the
     * committee. The smallest action: clear `reviewer_id` (release) or point it at
     * another available Reviewer (reassign), with a required reason and an audit
     * event. Only the system administrator route exposes this.
     */
    public function releaseReviewer(DocumentVersion $version, User $actor, ?int $newReviewerId, string $reason): DocumentVersion
    {
        $reason = trim($reason);

        return DB::transaction(function () use ($version, $actor, $newReviewerId, $reason): DocumentVersion {
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'A reason is required to release or reassign a Reviewer.']);
            }

            $locked = DocumentVersion::query()->whereKey($version->id)->lockForUpdate()->firstOrFail();
            $document = Document::query()->whereKey($locked->document_id)->lockForUpdate()->firstOrFail();

            abort_if($locked->reviewer_id === null, 422, 'This version is not holding a Reviewer.');
            abort_unless(
                in_array($locked->status, ['submitted', 'returned_for_revision'], true),
                409,
                'Only a version the Reviewer still holds can be released or reassigned.',
            );

            $current = User::query()->whereKey($locked->reviewer_id)->first();
            abort_if(
                $current !== null && $this->reviewerCanStillAct($current, (int) $document->owning_unit_id),
                422,
                'That Reviewer can still act. Release is only for a Reviewer who is deactivated or no longer in the committee.',
            );

            if ($newReviewerId !== null) {
                abort_if((int) $newReviewerId === (int) $locked->reviewer_id, 422, 'Choose a different Reviewer to reassign to.');
                abort_unless(User::query()->whereKey($newReviewerId)->exists(), 422, 'The chosen Reviewer does not exist.');
                $busy = DocumentVersion::query()
                    ->reservingReviewer($newReviewerId)
                    ->where('id', '<>', $locked->id)
                    ->exists();
                abort_if($busy, 422, 'The chosen Reviewer is already reviewing another document.');
            }

            $previousReviewerId = (int) $locked->reviewer_id;
            $locked->update(['reviewer_id' => $newReviewerId]);
            $this->audit->record(
                'document_version',
                $locked->id,
                $document,
                $actor,
                $newReviewerId === null ? 'document.reviewer.released' : 'document.reviewer.reassigned',
                null,
                null,
                $reason,
                [
                    'previous_reviewer_id' => $previousReviewerId,
                    'new_reviewer_id' => $newReviewerId,
                    'released_by_user_id' => (int) $actor->id,
                ],
            );

            return $locked->refresh();
        });
    }

    /** True when the Reviewer is active and still a Reviewer in the owning committee. */
    private function reviewerCanStillAct(User $reviewer, int $unitId): bool
    {
        if (! $reviewer->is_active) {
            return false;
        }

        $today = Institution::localDate();

        return DB::table('user_role_assignments as assignments')
            ->join('roles', 'roles.id', '=', 'assignments.role_id')
            ->where('assignments.user_id', $reviewer->id)
            ->where('assignments.organizational_unit_id', $unitId)
            ->where('roles.code', 'DIVISION_HEAD')
            ->where('roles.is_active', true)
            ->whereDate('assignments.valid_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('assignments.valid_until')->orWhereDate('assignments.valid_until', '>=', $today))
            ->exists();
    }

    /**
     * D-020: a first registration is 1.0. A later registration takes the latest
     * released label and the revision kind KMT chose. An unparseable prior label
     * (an imported label such as "Rev 0" or "1") requires KMT to supply the new
     * label explicitly; it is never guessed.
     *
     * @param array<string, mixed> $input
     * @return array{0: string, 1: string|null}
     */
    private function revisionLabel(DocumentVersion $version, array $input): array
    {
        $explicit = trim((string) ($input['revision_label'] ?? ''));
        if ($explicit !== '' && ! preg_match('/^\d+\.\d+$/', $explicit)) {
            throw ValidationException::withMessages(['revision_label' => 'Enter the revision label as Major.Minor, for example 1.1 or 2.0.']);
        }

        $latestReleased = DocumentVersion::query()
            ->where('document_id', $version->document_id)
            ->where('id', '<>', $version->id)
            ->where('status', 'released')
            ->orderByDesc('sequence_no')
            ->lockForUpdate()
            ->first();

        if ($latestReleased === null) {
            // First registration: 1.0. An imported source label already stored on
            // the version is preserved as evidence rather than overwritten.
            $label = $explicit !== '' ? $explicit : ($version->revision_label ?: '1.0');

            return [$label, $input['revision_kind'] ?? $version->revision_kind];
        }

        if ($explicit !== '') {
            return [$explicit, $input['revision_kind'] ?? null];
        }

        if (! preg_match('/^(\d+)\.(\d+)$/', (string) $latestReleased->revision_label, $parts)) {
            throw ValidationException::withMessages([
                'revision_label' => sprintf(
                    'The previous released revision label "%s" is not a Major.Minor value, so KMT must enter the new revision label explicitly.',
                    (string) $latestReleased->revision_label,
                ),
            ]);
        }

        $kind = $input['revision_kind'] ?? null;
        if (! in_array($kind, ['major', 'minor'], true)) {
            throw ValidationException::withMessages(['revision_kind' => 'Choose whether this is a minor or major revision.']);
        }

        $major = (int) $parts[1];
        $minor = (int) $parts[2];

        return [
            $kind === 'major' ? ($major + 1).'.0' : $major.'.'.($minor + 1),
            $kind,
        ];
    }

    private function dateValue(?string $value, string $field): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            throw ValidationException::withMessages([$field => 'Enter a valid date in YYYY-MM-DD format.']);
        }

        return $value;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $message = $exception->getMessage();

        return $sqlState === '23000'
            || str_contains($message, 'UNIQUE constraint failed')
            || str_contains($message, 'Duplicate entry');
    }
}
