<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'project_id',
        'date',
        'status',
        'check_in_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_out_of_range',
        'check_in_distance_m',
        'check_out_at',
        'check_out_lat',
        'check_out_lng',
        'check_out_out_of_range',
        'check_out_distance_m',
        'break_in_at',
        'break_in_lat',
        'break_in_lng',
        'break_out_at',
        'break_out_lat',
        'break_out_lng',
        'total_break_minutes',
        'overbreak_minutes',
        'work_minutes',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date'                  => 'date',
        'check_in_at'           => 'datetime',
        'check_out_at'          => 'datetime',
        'break_in_at'           => 'datetime',
        'break_out_at'          => 'datetime',
        'check_in_lat'          => 'decimal:7',
        'check_in_lng'          => 'decimal:7',
        'check_out_lat'         => 'decimal:7',
        'check_out_lng'         => 'decimal:7',
        'break_in_lat'          => 'decimal:7',
        'break_in_lng'          => 'decimal:7',
        'break_out_lat'         => 'decimal:7',
        'break_out_lng'         => 'decimal:7',
        'check_in_out_of_range' => 'boolean',
        'check_out_out_of_range'=> 'boolean',
        'total_break_minutes'   => 'integer',
        'overbreak_minutes'     => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(AttendanceFile::class);
    }

    public function selfieIn()
    {
        return $this->files()->where('kind', 'selfie_in')->first();
    }

    public function selfieOut()
    {
        return $this->files()->where('kind', 'selfie_out')->first();
    }

    public function events(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    /* === BRD FR-003 helpers ====================================== */

    public function isOnBreak(): bool
    {
        return $this->break_in_at !== null && $this->break_out_at === null;
    }

    public function hasCompletedBreakToday(): bool
    {
        return $this->break_in_at !== null && $this->break_out_at !== null;
    }
}
