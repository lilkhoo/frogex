<?php

namespace App\Models;

use App\Enums\SalesTargetStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Target sales per-karyawan per-proyek per-bulan.
 * Tiap baris = 1 karyawan @ 1 proyek @ 1 bulan.
 */
class SalesTarget extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'user_id',
        'period_year',
        'period_month',
        'monthly_target_amount',
        'working_days_count',
        'kpi_definitions',
        'status',
        'created_by',
        'published_by',
        'published_at',
    ];

    protected $casts = [
        'kpi_definitions'        => 'array',
        'monthly_target_amount'  => 'decimal:2',
        'period_year'            => 'integer',
        'period_month'           => 'integer',
        'working_days_count'     => 'integer',
        'published_at'           => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function breakdowns(): HasMany
    {
        return $this->hasMany(DailyTargetBreakdown::class)->orderBy('date');
    }

    public function dailySalesEntries(): HasMany
    {
        return $this->hasMany(DailySalesEntry::class);
    }

    public function dailyKpiEntries(): HasMany
    {
        return $this->hasMany(DailyKpiEntry::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', SalesTargetStatus::Published->value);
    }

    public function scopeForPeriod(Builder $query, int $year, int $month): Builder
    {
        return $query->where('period_year', $year)->where('period_month', $month);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function periodStart(): Carbon
    {
        return Carbon::create($this->period_year, $this->period_month, 1)->startOfMonth();
    }

    public function periodEnd(): Carbon
    {
        return $this->periodStart()->copy()->endOfMonth();
    }

    public function isPublished(): bool
    {
        return $this->status === SalesTargetStatus::Published->value;
    }

    /** Decimal daily amount = monthly / working_days_count (atau 0 jika belum dibreakdown). */
    public function dailyTargetAmount(): float
    {
        if ($this->working_days_count <= 0) return 0;
        return round((float) $this->monthly_target_amount / $this->working_days_count, 2);
    }
}
