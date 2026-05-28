<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DailySalesEntry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'project_id',
        'sales_target_id',
        'date',
        'amount',
        'notes',
    ];

    protected $casts = [
        'date'   => 'date',
        'amount' => 'decimal:2',
    ];

    public function user(): BelongsTo            { return $this->belongsTo(User::class); }
    public function project(): BelongsTo         { return $this->belongsTo(Project::class); }
    public function target(): BelongsTo          { return $this->belongsTo(SalesTarget::class, 'sales_target_id'); }
    public function kpiEntries(): HasMany        { return $this->hasMany(DailyKpiEntry::class); }

    public function scopeForUserPeriod(Builder $q, int $userId, $start, $end): Builder
    {
        return $q->where('user_id', $userId)->whereBetween('date', [$start, $end]);
    }
}
