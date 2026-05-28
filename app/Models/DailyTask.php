<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Task harian personal — milik user_id, di project_id, pada tanggal date.
 * Renew daily (slate kosong tiap hari), tetapi histori per-tanggal tersimpan.
 */
class DailyTask extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'project_id',
        'date',
        'title',
        'is_done',
        'sort_order',
        'done_at',
    ];

    protected $casts = [
        'date'       => 'date',
        'is_done'    => 'boolean',
        'sort_order' => 'integer',
        'done_at'    => 'datetime',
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
        return $this->hasMany(DailyTaskFile::class)->latest();
    }

    public function scopeForDate(Builder $q, Carbon|string $date): Builder
    {
        $d = $date instanceof Carbon ? $date->toDateString() : $date;
        return $q->whereDate('date', $d);
    }

    public function scopeForUser(Builder $q, int $userId): Builder
    {
        return $q->where('user_id', $userId);
    }

    public function scopeForProject(Builder $q, int $projectId): Builder
    {
        return $q->where('project_id', $projectId);
    }
}
