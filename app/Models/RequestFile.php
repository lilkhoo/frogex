<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class RequestFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'manual_request_id',
        'type',
        'path',
        'url',
        'label',
        'original_name',
        'mime',
        'size_bytes',
        'uploaded_by',
    ];

    protected $appends = ['url', 'is_link', 'display_name'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ManualRequest::class, 'manual_request_id');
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
            'files.request',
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
