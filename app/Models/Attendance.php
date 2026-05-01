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
        'work_minutes',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'date'                  => 'date',
        'check_in_at'           => 'datetime',
        'check_out_at'          => 'datetime',
        'check_in_lat'          => 'decimal:7',
        'check_in_lng'          => 'decimal:7',
        'check_out_lat'         => 'decimal:7',
        'check_out_lng'         => 'decimal:7',
        'check_in_out_of_range' => 'boolean',
        'check_out_out_of_range'=> 'boolean',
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
}
