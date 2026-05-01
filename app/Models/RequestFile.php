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
        'path',
        'original_name',
        'mime',
        'size_bytes',
    ];

    protected $appends = ['url'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ManualRequest::class, 'manual_request_id');
    }

    public function getUrlAttribute(): string
    {
        return URL::temporarySignedRoute(
            'files.request',
            now()->addMinutes(30),
            ['file' => $this->id]
        );
    }
}
