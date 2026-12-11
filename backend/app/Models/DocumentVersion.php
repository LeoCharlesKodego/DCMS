<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentVersion extends Model
{
    protected $fillable = ['document_id', 'sequence_no', 'revision_label', 'revision_kind', 'proposed_effective_date', 'effective_date', 'next_review_date', 'version_code', 'change_summary', 'status', 'superseded_at', 'supersession_remark', 'supersession_remark_date', 'workflow_step', 'workflow_pass_no', 'reviewer_id', 'created_by_user_id'];

    protected function casts(): array
    {
        return ['proposed_effective_date' => 'date:Y-m-d', 'effective_date' => 'date:Y-m-d', 'next_review_date' => 'date:Y-m-d', 'superseded_at' => 'datetime', 'supersession_remark_date' => 'date:Y-m-d'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * A Reviewer is reserved from the moment the Owner submits to them until they
     * forward the version to KMT. A Division return keeps the version with the
     * Owner but not with the Reviewer, so `returned_for_revision` still counts
     * (D-082, D-087). Forwarding clears `reviewer_id`, so every later status
     * releases the Reviewer automatically.
     */
    public function scopeReservingReviewer(Builder $query, int $reviewerId): Builder
    {
        return $query->where('reviewer_id', $reviewerId)
            ->whereIn('status', ['submitted', 'returned_for_revision']);
    }

    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class)->orderBy('uploaded_at');
    }

    public function workflowDecisions(): HasMany
    {
        return $this->hasMany(DocumentWorkflowDecision::class)->orderBy('decided_at');
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(DocumentDistribution::class)->orderByDesc('issued_at');
    }

}
