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
        'path',
        'original_name',
        'mime',
        'size_bytes',
        'note',
    ];

    protected $appends = ['url'];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return URL::temporarySignedRoute(
            'files.activity',
            now()->addMinutes(30),
            ['file' => $this->id]
        );
    }
}
