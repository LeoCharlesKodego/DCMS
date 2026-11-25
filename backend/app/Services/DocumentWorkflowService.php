<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\DocumentWorkflowDecision;
use App\Models\SubmissionValidationRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The single fixed ONP document workflow. It applies to every document type:
 *
 * 1. The Process Owner submits the version.
 * 2. The Division Head who owns the document's unit reviews it, and may return it
 *    to the owner with a reason.
 * 3. KMT verifies the submission checks, and may return it for correction.
 * 4. The MCC gives final approval, or rejects the version. A rejection is recorded
 *    as its own decision value and also starts a new pass at step 1.
 * 5. KMT confirms the effective date and releases the version.
 *
 * Approval stays separate from release. Decisions are append-only, and the audit
 * trail records every step change.
 */
class DocumentWorkflowService
{
    public const STEP_DIVISION_HEAD = 'division_head_review';
    public const STEP_KMT_VERIFICATION = 'kmt_verification';
    public const STEP_MCC_APPROVAL = 'mcc_approval';
    public const STEP_KMT_RELEASE = 'kmt_release';

    /** @var array<string, array{number: int, label: string, action: string, permission: string, permission_scope: string, waiting_on: string, decisions: list<string>}> */
    private const STEPS = [
        self::STEP_DIVISION_HEAD => [
            'number' => 2,
            'label' => 'Division: Review',
            'action' => 'review',
            'permission' => 'document.review.division_head',
            'permission_scope' => 'organizational_unit',
            'waiting_on' => 'the Division Head who owns this document',
            'decisions' => ['reviewed', 'returned_for_revision'],
        ],
        self::STEP_KMT_VERIFICATION => [
            'number' => 3,
            'label' => 'KMT: Format Review',
            'action' => 'verification',
            'permission' => 'document.submission.verify',
            'permission_scope' => 'institution',
            'waiting_on' => 'KMT: Format Review',
            'decisions' => ['verified', 'returned_for_revision'],
        ],
        self::STEP_MCC_APPROVAL => [
            'number' => 4,
            'label' => 'MCC: Approval',
            'action' => 'approval',
            'permission' => 'document.master_copy.approve.manual_sop_guideline',
            'permission_scope' => 'institution',
            'waiting_on' => 'the Medical Center Chief',
            'decisions' => ['approved', 'returned_for_revision', 'rejected'],
        ],
        self::STEP_KMT_RELEASE => [
            'number' => 5,
            'label' => 'KMT: Registration and Archiving',
            'action' => 'release',
            'permission' => 'document.release.registered',
            'permission_scope' => 'institution',
            'waiting_on' => 'KMT: Registration and Archiving',
            'decisions' => [],
        ],
    ];

    public function __construct(
        private readonly AuthorizationService $authorization,
        private readonly DocumentAuditService $audit,
    ) {}

    /** @return array{step: string|null, step_no: int|null, label: string|null, action_type: string|null, decisions: list<string>, can_decide: bool, waiting_on: string|null, pass_no: int, completed: bool} */
    public function stateFor(DocumentVersion $version, ?User $actor = null): array
    {
        $stepKey = $version->workflow_step;
        $step = $stepKey === null ? null : (self::STEPS[$stepKey] ?? null);
        $canDecide = $step !== null && $actor !== null && $step['action'] !== 'release'
            && $this->canActOnStep($version, $version->document, $actor, $step);

        return [
            'step' => $step === null ? null : $stepKey,
            'step_no' => $step['number'] ?? null,
            'label' => $step['label'] ?? null,
            'action_type' => $step['action'] ?? null,
            'decisions' => $canDecide ? $step['decisions'] : [],
            'can_decide' => $canDecide,
            'waiting_on' => $step['waiting_on'] ?? null,
            'pass_no' => (int) $version->workflow_pass_no,
            'completed' => $step === null && in_array($version->status, ['approved', 'scheduled', 'released', 'superseded'], true),
        ];
    }

    /** A plain-language reason the viewer cannot decide the current step, or null. */
    public function decisionReasonFor(DocumentVersion $version, ?User $actor): ?string
    {
        if ($actor === null || $version->workflow_step === null) {
            return null;
        }

        $step = self::STEPS[$version->workflow_step] ?? null;
        if ($step === null) {
            return null;
        }

        $document = $version->document;
        if (! $this->authorization->allows($actor, 'document.registry.view', (int) $document->owning_unit_id)) {
            return 'You do not have access to this document.';
        }

        if ((int) $actor->id === (int) $version->created_by_user_id || (int) $actor->id === (int) $document->owner_user_id) {
            return 'You submitted this document, so you cannot decide it.';
        }

        if ($step['action'] === 'release') {
            return $this->authorization->allows($actor, 'document.release.registered')
                ? null
                : 'This step is waiting on KMT: Registration and Archiving.';
        }

        if ($this->actorDecidedInPass($version, $actor)) {
            return 'You have already decided another step in this review pass.';
        }

        return $this->canActOnStep($version, $document, $actor, $step)
            ? null
            : 'This step is waiting for '.$step['waiting_on'].'.';
    }

    /**
     * The reason recorded for the most recent return or rejection, shown to the
     * document owner when a version comes back. Null while the version is in flow.
     *
     * @return array{decision_type: string, label: string, step_no: int|null, step_label: string|null, reason: string|null, decided_at: string|null, actor: string|null}|null
     */
    public function returnReasonFor(DocumentVersion $version): ?array
    {
        if ($version->status !== 'returned_for_revision') {
            return null;
        }

        $decision = DocumentWorkflowDecision::query()
            ->with('actor:id,name')
            ->where('document_version_id', $version->id)
            ->whereIn('decision_type', ['returned_for_revision', 'rejected'])
            ->orderByDesc('decided_at')
            ->orderByDesc('id')
            ->first();

        if ($decision === null) {
            return null;
        }

        $step = self::STEPS[$decision->step_key] ?? null;
        $label = match (true) {
            $decision->decision_type === 'rejected' => 'Rejected',
            $decision->step_key === self::STEP_DIVISION_HEAD => 'Return to Owner',
            $decision->step_key === self::STEP_MCC_APPROVAL => 'Returned',
            default => 'Corrections needed',
        };

        return [
            'decision_type' => $decision->decision_type,
            'label' => $label,
            'step_no' => $step['number'] ?? null,
            'step_label' => $step['label'] ?? null,
            'reason' => $decision->comment,
            'decided_at' => $decision->decided_at?->toISOString(),
            'actor' => $decision->actor?->name,
        ];
    }

    /** Starts step 2, or opens the next pass after a return. */
    public function begin(DocumentVersion $version, Document $document, User $actor): void
    {
        $resubmission = (int) $version->workflow_pass_no > 0;
        $version->update([
            'status' => 'submitted',
            'workflow_step' => self::STEP_DIVISION_HEAD,
            'workflow_pass_no' => (int) $version->workflow_pass_no + 1,
        ]);

        $this->audit->record(
            'document_version',
            $version->id,
            $document,
            $actor,
            $resubmission ? 'workflow.resubmitted' : 'workflow.started',
            'submitted',
            self::STEP_DIVISION_HEAD,
            null,
            ['step_key' => self::STEP_DIVISION_HEAD, 'pass_no' => (int) $version->workflow_pass_no],
        );
    }

    public function recordDecision(DocumentVersion $version, User $actor, string $decisionType, ?string $comment = null): DocumentWorkflowDecision
    {
        return DB::transaction(function () use ($version, $actor, $decisionType, $comment): DocumentWorkflowDecision {
            $locked = DocumentVersion::query()->whereKey($version->id)->lockForUpdate()->firstOrFail();
            $document = Document::query()->whereKey($locked->document_id)->lockForUpdate()->firstOrFail();

            $stepKey = $locked->workflow_step;
            $step = $stepKey === null ? null : (self::STEPS[$stepKey] ?? null);
            abort_unless($step !== null, 409, 'This document is not waiting for a workflow decision.');
            abort_unless($step['action'] !== 'release', 409, 'Release is recorded with the document release action.');
            abort_unless(in_array($decisionType, $step['decisions'], true), 422, 'This decision does not match the current workflow step.');
            abort_unless($this->authorization->allows($actor, 'document.registry.view', (int) $document->owning_unit_id), 403, 'You do not have access to this document.');
            abort_unless($this->canActOnStep($locked, $document, $actor, $step), 403, 'Your active role assignment does not authorize this workflow step.');

            if (in_array($decisionType, ['returned_for_revision', 'rejected'], true) && trim((string) $comment) === '') {
                throw ValidationException::withMessages(['comment' => 'A reason is required when returning or rejecting a document.']);
            }
            if ($stepKey === self::STEP_KMT_VERIFICATION && $decisionType === 'verified') {
                $this->assertSubmissionChecksResolved($locked, $comment, $actor);
            }

            $decision = DocumentWorkflowDecision::query()->create([
                'document_version_id' => $locked->id,
                'step_key' => $stepKey,
                'pass_no' => (int) $locked->workflow_pass_no,
                'actor_user_id' => $actor->id,
                'decision_type' => $decisionType,
                'comment' => $comment,
                'decided_at' => now(),
            ]);
            $this->audit->record('document_workflow_decision', $decision->id, $document, $actor, 'workflow.decision_recorded', $stepKey, $decisionType, $comment, [
                'step_key' => $stepKey,
                'step_no' => $step['number'],
                'pass_no' => (int) $locked->workflow_pass_no,
            ]);

            $previousStatus = $locked->status;

            // A return and an MCC rejection both send the version back to its owner
            // (step 1). The stored decision value keeps the two distinct.
            if (in_array($decisionType, ['returned_for_revision', 'rejected'], true)) {
                $locked->update(['status' => 'returned_for_revision', 'workflow_step' => null]);
                $this->audit->record(
                    'document_version',
                    $locked->id,
                    $document,
                    $actor,
                    $decisionType === 'rejected' ? 'version.rejected' : 'version.returned_for_revision',
                    $previousStatus,
                    'returned_for_revision',
                    $comment,
                    [
                        'step_key' => $stepKey,
                        'decision_type' => $decisionType,
                        'returned_to_user_id' => (int) $document->owner_user_id,
                    ],
                );

                return $decision;
            }

            [$nextStatus, $nextStep, $eventType] = match ($stepKey) {
                self::STEP_DIVISION_HEAD => ['in_review', self::STEP_KMT_VERIFICATION, 'version.reviewed'],
                self::STEP_KMT_VERIFICATION => ['ready_for_approval', self::STEP_MCC_APPROVAL, 'version.verified'],
                default => ['approved', self::STEP_KMT_RELEASE, 'version.approved'],
            };

            $locked->update(['status' => $nextStatus, 'workflow_step' => $nextStep]);
            $this->audit->record('document_version', $locked->id, $document, $actor, $eventType, $previousStatus, $nextStatus, $comment, [
                'step_key' => $stepKey,
                'next_step' => $nextStep,
            ]);

            if ($stepKey === self::STEP_MCC_APPROVAL) {
                $this->audit->record('document_version', $locked->id, $document, $actor, 'workflow.approved', self::STEP_MCC_APPROVAL, self::STEP_KMT_RELEASE);
            }

            return $decision;
        });
    }

    /** Step 5: the release action records its own decision and clears the workflow step. */
    public function recordRelease(DocumentVersion $version, Document $document, User $actor, ?string $comment = null): void
    {
        if ($version->workflow_step === null) {
            return;
        }

        $decision = DocumentWorkflowDecision::query()->create([
            'document_version_id' => $version->id,
            'step_key' => self::STEP_KMT_RELEASE,
            'pass_no' => (int) $version->workflow_pass_no,
            'actor_user_id' => $actor->id,
            'decision_type' => 'released',
            'comment' => $comment,
            'decided_at' => now(),
        ]);
        $baseCode = $document->masterCodeRegisterEntry?->base_code;
        $version->update([
            'workflow_step' => null,
            // The official version number is recorded only when KMT releases it.
            'version_code' => $baseCode === null ? null : $baseCode.' Rev '.$version->revision_label,
        ]);
        $this->audit->record('document_workflow_decision', $decision->id, $document, $actor, 'workflow.decision_recorded', self::STEP_KMT_RELEASE, 'released', $comment, [
            'step_key' => self::STEP_KMT_RELEASE,
            'step_no' => self::STEPS[self::STEP_KMT_RELEASE]['number'],
            'pass_no' => (int) $version->workflow_pass_no,
        ]);
    }

    /** @param array{permission: string, permission_scope: string} $step */
    private function canActOnStep(DocumentVersion $version, Document $document, User $actor, array $step): bool
    {
        if (! $actor->is_active) {
            return false;
        }
        if ((int) $actor->id === (int) $version->created_by_user_id || (int) $actor->id === (int) $document->owner_user_id) {
            return false;
        }
        if ($this->actorDecidedInPass($version, $actor)) {
            return false;
        }

        $scopeUnitId = $step['permission_scope'] === 'organizational_unit' ? (int) $document->owning_unit_id : null;

        return $this->authorization->allows($actor, $step['permission'], $scopeUnitId);
    }

    /** One account cannot decide two steps of the same review pass. */
    private function actorDecidedInPass(DocumentVersion $version, User $actor): bool
    {
        return DocumentWorkflowDecision::query()
            ->where('document_version_id', $version->id)
            ->where('pass_no', (int) $version->workflow_pass_no)
            ->where('actor_user_id', $actor->id)
            ->whereIn('step_key', [self::STEP_DIVISION_HEAD, self::STEP_KMT_VERIFICATION, self::STEP_MCC_APPROVAL])
            ->exists();
    }

    private function assertSubmissionChecksResolved(DocumentVersion $version, ?string $reason, User $actor): void
    {
        $version->loadMissing('files');
        $hasResolvable = false;
        $runs = [];
        foreach ($version->files()->where('is_current', true)->get() as $file) {
            $run = SubmissionValidationRun::query()->where('document_file_id', $file->id)->latest('run_number')->first();
            abort_unless($run && $run->status !== 'blocked', 422, 'Submission checks are missing or contain a hard block.');
            $runs[] = $run;
            foreach ($run->findings as $finding) {
                abort_unless(($finding['result'] ?? null) !== 'block', 422, 'A hard block cannot be waived; correct the file or identity and resubmit.');
                if (in_array($finding['result'] ?? null, ['warning', 'manual', 'not_checked'], true)) {
                    $hasResolvable = true;
                }
            }
        }
        abort_unless(! $hasResolvable || trim((string) $reason) !== '', 422, 'KMT must record a reason for resolving warnings or manual checks.');
        if (! $hasResolvable) {
            return;
        }

        foreach ($runs as $run) {
            $findings = $run->findings;
            foreach ($findings as &$finding) {
                if (in_array($finding['result'] ?? null, ['warning', 'manual', 'not_checked'], true)) {
                    $finding['resolution_reason'] = trim((string) $reason);
                    $finding['resolved_by_user_id'] = (int) $actor->id;
                    $finding['resolved_at'] = now()->toISOString();
                }
            }
            $run->update(['findings' => $findings]);
        }
    }
}
