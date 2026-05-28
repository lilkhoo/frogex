<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/**
 * Attachment di daily_tasks — bisa file (storage local + signed URL)
 * atau link eksternal. Mirror dari ActivityFile.
 */
class DailyTaskFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'daily_task_id',
        'uploaded_by',
        'type',
        'path',
        'url',
        'label',
        'original_name',
        'mime',
        'size_bytes',
        'note',
    ];

    protected $appends = ['url', 'is_link', 'display_name'];

    public function task(): BelongsTo
    {
        return $this->belongsTo(DailyTask::class, 'daily_task_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getRawUrl(): ?string
    {
        return $this->attributes['url'] ?? null;
    }

    public function getUrlAttribute(): ?string
    {
        if (($this->attributes['type'] ?? 'file') === 'link') {
            return $this->attributes['url'] ?? null;
        }

        return URL::temporarySignedRoute(
            'files.daily-task',
            now()->addMinutes(30),
            ['file' => $this->id]
        );
    }

    public function getIsLinkAttribute(): bool
    {
        return ($this->attributes['type'] ?? 'file') === 'link';
    }

    public function getDisplayNameAttribute(): string
    {
        if ($this->is_link) {
            return $this->label ?: ($this->attributes['url'] ?? 'Link');
        }
        return $this->original_name ?: 'File';
    }
}
