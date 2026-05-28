<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'address',
        'latitude',
        'longitude',
        'radius_m',
        'work_start',
        'work_end',
        'start_date',
        'end_date',
        'status',
        'created_by',
    ];

    protected $casts = [
        'latitude'   => 'decimal:7',
        'longitude'  => 'decimal:7',
        'radius_m'   => 'integer',
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_users')
            ->withPivot(['role', 'assigned_at'])
            ->withTimestamps();
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectUser::class);
    }

    public function admins(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'admin_proyek');
    }

    public function supervisors(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'supervisor');
    }

    public function karyawan(): BelongsToMany
    {
        return $this->users()->wherePivot('role', 'karyawan');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function manualRequests(): HasMany
    {
        return $this->hasMany(ManualRequest::class);
    }

    public function salesTargets(): HasMany
    {
        return $this->hasMany(SalesTarget::class);
    }

    public function dailySalesEntries(): HasMany
    {
        return $this->hasMany(DailySalesEntry::class);
    }

    public function dailyKpiEntries(): HasMany
    {
        return $this->hasMany(DailyKpiEntry::class);
    }

    /**
     * Target aktif (published) untuk user tertentu di bulan & tahun.
     * Karena target sekarang per-individu, harus tahu siapa.
     */
    public function activeTargetForUser(int $userId, int $year, int $month): ?SalesTarget
    {
        return $this->salesTargets()
            ->published()
            ->forPeriod($year, $month)
            ->forUser($userId)
            ->first();
    }

    /**
     * Semua target user (published) untuk bulan/tahun → agregat tim.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, SalesTarget>
     */
    public function activeTargetsForMonth(int $year, int $month)
    {
        return $this->salesTargets()
            ->published()
            ->forPeriod($year, $month)
            ->get();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function distanceMetersTo(?float $lat, ?float $lng): ?int
    {
        if ($this->latitude === null || $this->longitude === null || $lat === null || $lng === null) {
            return null;
        }

        $earthRadius = 6371000;
        $lat1 = deg2rad((float) $this->latitude);
        $lat2 = deg2rad($lat);
        $dLat = deg2rad($lat - (float) $this->latitude);
        $dLng = deg2rad($lng - (float) $this->longitude);

        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    public function isWithinRadius(?float $lat, ?float $lng): bool
    {
        $distance = $this->distanceMetersTo($lat, $lng);
        if ($distance === null) {
            return false;
        }
        return $distance <= $this->radius_m;
    }

    /**
     * BRD FR-001: progress proyek = round((completed / total active) * 100).
     * Task ber-status 'cancelled' tidak masuk denominator. Hitung on-the-fly
     * dengan single agregat query.
     */
    public function progressStats(): array
    {
        $row = $this->activities()
            ->whereIn('status', \App\Enums\ActivityStatus::activeForProgress())
            ->selectRaw(
                "COUNT(*) as total, SUM(status = ?) as completed",
                [\App\Enums\ActivityStatus::Completed->value]
            )
            ->first();

        $total     = (int) ($row->total ?? 0);
        $completed = (int) ($row->completed ?? 0);
        $percent   = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'total'     => $total,
            'completed' => $completed,
            'percent'   => $percent,
        ];
    }
}
