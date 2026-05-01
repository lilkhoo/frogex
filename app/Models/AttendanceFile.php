<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class AttendanceFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_id',
        'kind',
        'path',
        'original_name',
        'mime',
        'size_bytes',
    ];

    protected $appends = ['url'];

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function getUrlAttribute(): string
    {
        return URL::temporarySignedRoute(
            'files.attendance',
            now()->addMinutes(30),
            ['file' => $this->id]
        );
    }
}
