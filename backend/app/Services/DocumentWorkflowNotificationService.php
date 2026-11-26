<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\DocumentWorkflowDecision;
use App\Models\User;
use App\Models\UserNotification;

/**
 * Local, in-app workflow notifications (D-041, D-042). Recipients are resolved
 * by current permission and scope; nothing is broadcast and nothing is delivered
 * outside the application. Every call runs inside the caller's transaction, so a
 * rolled-back workflow action leaves no notification behind.
 *
 * When a step has no active account holding its permission, the document gets a
 * visible warning and an audit event so it cannot stall silently.
 */
class DocumentWorkflowNotificationService
{
    public function __construct(
        private readonly AuthorizationService $authorization,
        private readonly DocumentAuditService $audit,
    ) {}

    /** Step 2 opened: only the Division Head(s) scoped to the owning unit. */
    public function submissionReady(DocumentVersion $version, Document $document, User $actor): void
    {
        $this->notifyPermission(
            'document.review.division_head',
            (int) $document->owning_unit_id,
            $this->key($version, 'submitted:pass:'.(int) $version->workflow_pass_no),
            'Document awaiting Division: Review',
            sprintf(
                '%s submitted "%s" (pass %d). It awaits Division: Review by the Division Head who owns this document.',
                $actor->name,
                $document->title,
                (int) $version->workflow_pass_no,
            ),
            $version,
            $document,
            $actor,
            'Division: Review',
        );
    }

    /** Step 3 opened: KMT format reviewers. */
    public function formatReviewReady(DocumentVersion $version, Document $document, User $actor): void
    {
        $this->notifyPermission(
            'document.submission.verify',
            null,
            $this->key($version, 'verified_ready:pass:'.(int) $version->workflow_pass_no),
            'Document awaiting KMT: Format Review',
            sprintf('%s forwarded "%s" to KMT: Format Review.', $actor->name, $document->title),
            $version,
            $document,
            $actor,
            'KMT: Format Review',
        );
    }

    /** Step 4 opened: MCC approvers. */
    public function approvalReady(DocumentVersion $version, Document $document, User $actor): void
    {
        $this->notifyPermission(
            'document.master_copy.approve.manual_sop_guideline',
            null,
            $this->key($version, 'approval_ready:pass:'.(int) $version->workflow_pass_no),
            'Document awaiting MCC: Approval',
            sprintf('%s accepted "%s" at KMT: Format Review. It awaits MCC: Approval.', $actor->name, $document->title),
            $version,
            $document,
            $actor,
            'MCC: Approval',
        );
    }

    /** Step 5 opened: accounts that may register and archive. */
    public function registrationReady(DocumentVersion $version, Document $document, User $actor): void
    {
        $this->notifyPermission(
            'document.release.registered',
            null,
            $this->key($version, 'registration_ready:pass:'.(int) $version->workflow_pass_no),
            'Document awaiting KMT: Registration and Archiving',
            sprintf('%s approved "%s". It awaits KMT: Registration and Archiving.', $actor->name, $document->title),
            $version,
            $document,
            $actor,
            'KMT: Registration and Archiving',
        );
    }

    /**
     * Return or rejection: the owner alone receives the comment, step, actor,
     * and time. No other recipient ever sees the return comment text.
     */
    public function returnedToOwner(DocumentVersion $version, Document $document, DocumentWorkflowDecision $decision, string $stepLabel, User $actor): void
    {
        $label = $decision->decision_type === 'rejected' ? 'Rejected' : 'Returned for revision';
        $body = sprintf(
            '%s by %s at %s (pass %d, %s). Comment: %s',
            $label,
            $actor->name,
            $stepLabel,
            (int) $decision->pass_no,
            $decision->decided_at?->toDateTimeString() ?? now()->toDateTimeString(),
            (string) $decision->comment,
        );

        UserNotification::query()->firstOrCreate(
            ['user_id' => (int) $document->owner_user_id, 'dedupe_key' => $this->key($version, 'return:decision:'.$decision->id)],
            [
                'event_type' => 'workflow.'.$decision->decision_type,
                'title' => $label.': '.$document->title,
                'body' => $body,
                'target_type' => 'document_version',
                'target_id' => $version->id,
            ],
        );
    }

    /** Registration: the owner is told the assigned Rev, effective date, and reviewing KMT. */
    public function registered(DocumentVersion $version, Document $document, User $actor): void
    {
        UserNotification::query()->firstOrCreate(
            ['user_id' => (int) $document->owner_user_id, 'dedupe_key' => $this->key($version, 'registered')],
            [
                'event_type' => 'workflow.registered',
                'title' => 'Document registered: '.$document->title,
                'body' => sprintf(
                    'KMT: Registration and Archiving registered "%s" as Rev %s, effective %s. Registered by %s.',
                    $document->title,
                    (string) $version->revision_label,
                    $version->effective_date?->format('Y-m-d') ?? '',
                    $actor->name,
                ),
                'target_type' => 'document_version',
                'target_id' => $version->id,
            ],
        );
    }

    private function notifyPermission(
        string $permission,
        ?int $unitId,
        string $dedupeKey,
        string $title,
        string $body,
        DocumentVersion $version,
        Document $document,
        User $actor,
        string $stepLabel,
    ): void {
        $userIds = $this->authorization->userIdsWithPermission($permission, $unitId);

        if ($userIds === []) {
            $warning = sprintf(
                'No active account holds the permission for %s. An administrator must assign that role before this document can move on.',
                $stepLabel,
            );
            $document->update(['workflow_warning' => $warning]);
            $this->audit->record('document', $document->id, $document, $actor, 'workflow.no_recipient', null, null, $warning, [
                'step' => $stepLabel,
                'permission' => $permission,
                'scope_unit_id' => $unitId,
                'document_version_id' => $version->id,
            ]);

            return;
        }

        if ($document->workflow_warning !== null) {
            $document->update(['workflow_warning' => null]);
        }

        foreach ($userIds as $userId) {
            UserNotification::query()->firstOrCreate(
                ['user_id' => $userId, 'dedupe_key' => $dedupeKey],
                [
                    'event_type' => 'workflow.step_ready',
                    'title' => $title,
                    'body' => $body,
                    'target_type' => 'document_version',
                    'target_id' => $version->id,
                ],
            );
        }
    }

    private function key(DocumentVersion $version, string $suffix): string
    {
        return 'workflow:version:'.$version->id.':'.$suffix;
    }
}
