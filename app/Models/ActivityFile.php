<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class ActivityFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_id',
        'uploaded_by',
        'kind',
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

    /** Raw url column (untuk type='link'); accessor di-shadow oleh getUrlAttribute. */
    public function getRawUrl(): ?string
    {
        return $this->attributes['url'] ?? null;
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): ?string
    {
        if (($this->attributes['type'] ?? 'file') === 'link') {
            return $this->attributes['url'] ?? null;
        }

        return URL::temporarySignedRoute(
            'files.activity',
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
