<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Services\AuthorizationService;

class DocumentPermissionPolicy
{
    public function __construct(
        private readonly AuthorizationService $authorization,
        private readonly ?DocumentDistributionService $distributions = null,
    ) {}

    public const STAGE_DRAFTING = 'drafting';
    public const STAGE_RETURNED = 'returned';
    public const STAGE_IN_REVIEW = 'in_review';
    public const STAGE_REGISTERED = 'registered';

    /** @return self::STAGE_* */
    public function stageFor(DocumentVersion $version): string
    {
        return match ($version->status) {
            'draft' => self::STAGE_DRAFTING,
            'returned_for_revision' => self::STAGE_RETURNED,
            'released', 'superseded' => self::STAGE_REGISTERED,
            default => self::STAGE_IN_REVIEW,
        };
    }

    public function isRegistered(DocumentVersion $version): bool
    {
        return $this->stageFor($version) === self::STAGE_REGISTERED
            || $version->document?->status === 'active';
    }

    public function canView(User $user, DocumentVersion $version): bool
    {
        $document = $version->document;
        if ($document === null || ! $user->is_active) {
            return false;
        }

        $unitId = (int) $document->owning_unit_id;
        $stage = $this->stageFor($version);

        if ((int) $document->owner_user_id === (int) $user->id) {
            if ($stage === self::STAGE_IN_REVIEW) {
                return (bool) config('document_preview.owner_may_view_own_document_in_review', true);
            }

            return true;
        }

        if ($stage === self::STAGE_REGISTERED) {
            if ($this->authorization->allows($user, 'document.registry.view', $unitId)) {
                return true;
            }
            if ($this->distributions !== null && $this->distributions->canAccessVersion($user, (int) $version->id)) {
                return true;
            }

            return false;
        }

        if ($stage !== self::STAGE_IN_REVIEW) {
            return false;
        }

        return $this->isStageActor($user, $version, $unitId);
    }

    public function canEdit(User $user, DocumentVersion $version): bool
    {
        $document = $version->document;
        if ($document === null || (int) $document->owner_user_id !== (int) $user->id) {
            return false;
        }

        return in_array($version->status, ['draft', 'returned_for_revision'], true);
    }

    /**
     * Whether the given user may download the document file for editing.
     *
     * Only the Process Owner of the document may download for editing, and
     * only while the version is Drafting or Returned, and only when the
     * editor provider is 'none'. Reviewer, KMT, MCC, and authorized staff
     * never download for editing (KMT may download registered versions;
     * see canDownloadRegistered()).
     */
    public function canDownloadForEdit(User $user, DocumentVersion $version): bool
    {
        if (! $this->isOwner($user, $version)) {
            return false;
        }

        if (! in_array($version->status, ['draft', 'returned_for_revision'], true)) {
            return false;
        }

        return $this->isEditorProviderNone();
    }

    /**
     * Whether the given user may download a registered document file.
     *
     * Owner decision (D-088): KMT: Registration and Archiving may download a
     * registered (released or superseded) version from the register, so the
     * registered copy can be archived or printed. This is independent of the
     * editor provider, which only gates the Owner's edit download. Nobody
     * else downloads registered files; unregistered files stay Owner-only.
     */
    public function canDownloadRegistered(User $user, DocumentVersion $version): bool
    {
        if ($this->stageFor($version) !== self::STAGE_REGISTERED) {
            return false;
        }

        return $this->authorization->allows($user, 'document.release.registered');
    }

    private function isOwner(User $user, DocumentVersion $version): bool
    {
        $document = $version->document;
        if ($document === null) {
            return false;
        }

        return (int) $document->owner_user_id === (int) $user->id;
    }

    private function isEditorProviderNone(): bool
    {
        $provider = (string) config('document_preview.editor_provider');

        if ($provider === 'none') {
            return true;
        }

        // Any other value is treated as 'not available' and behaves as 'none'
        // for downloads, so nothing is exposed, and a warning is logged.
        if (in_array($provider, ['onlyoffice', 'zetaoffice'], true)) {
            return false;
        }

        // Unknown provider: treat as not available.
        return false;
    }

    public function canComment(User $user, DocumentVersion $version): bool
    {
        if ($this->stageFor($version) !== self::STAGE_IN_REVIEW) {
            return false;
        }
        $document = $version->document;
        if ($document === null) {
            return false;
        }

        return $this->isStageActor($user, $version, (int) $document->owning_unit_id);
    }

    public function canReturn(User $user, DocumentVersion $version): bool
    {
        // Returns are decisions; the registration step has none.
        if ($version->workflow_step === \App\Services\DocumentWorkflowService::STEP_KMT_REGISTRATION) {
            return false;
        }

        return $this->canComment($user, $version);
    }

    private function isStageActor(User $user, DocumentVersion $version, int $unitId): bool
    {
        $step = $version->workflow_step;

        return match ($step) {
            \App\Services\DocumentWorkflowService::STEP_DIVISION_HEAD => $this->isDivisionHeadReviewer($user, $version, $unitId),
            \App\Services\DocumentWorkflowService::STEP_KMT_VERIFICATION => $this->authorization->allows($user, 'document.submission.verify', $unitId),
            \App\Services\DocumentWorkflowService::STEP_MCC_APPROVAL => $this->authorization->allows($user, 'document.master_copy.approve.manual_sop_guideline', $unitId),
            \App\Services\DocumentWorkflowService::STEP_DIRECT_MCC => $this->authorization->allows($user, 'document.master_copy.approve.manual_sop_guideline', $unitId),
            default => false,
        };
    }

    /** Division: Review may be assigned to a specific reviewer (cross-committee allowed). */
    private function isDivisionHeadReviewer(User $user, DocumentVersion $version, int $unitId): bool
    {
        if ($version->reviewer_id !== null) {
            return (int) $user->id === (int) $version->reviewer_id;
        }

        return $this->authorization->allows($user, 'document.review.division_head', $unitId);
    }
}
