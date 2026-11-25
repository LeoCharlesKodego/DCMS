<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only evidence for each decision taken in the fixed document workflow. */
class DocumentWorkflowDecision extends Model
{
    public $timestamps = false;

    protected $fillable = ['document_version_id', 'step_key', 'pass_no', 'actor_user_id', 'decision_type', 'comment', 'decided_at'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Workflow decisions are append-only.'));
        static::deleting(fn () => throw new LogicException('Workflow decisions are append-only.'));
    }

    public function documentVersion(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
