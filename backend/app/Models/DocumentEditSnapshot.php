<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentEditSnapshot extends Model
{
    protected $fillable = [
        'document_id', 'document_version_id', 'document_file_id', 'saved_by_user_id',
        'storage_key', 'media_type', 'byte_size', 'sha256', 'saved_at',
    ];

    protected function casts(): array
    {
        return ['saved_at' => 'datetime', 'byte_size' => 'integer'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'document_version_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(DocumentFile::class, 'document_file_id');
    }

    public function savedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saved_by_user_id');
    }
}
