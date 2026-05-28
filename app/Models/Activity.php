<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'created_by',
        'assigned_to',
        'title',
        'description',
        'target_date',
        'status',
        'progress',
        'completed_at',
    ];

    protected $casts = [
        'target_date'  => 'date',
        'completed_at' => 'datetime',
        'progress'     => 'integer',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ActivityFile::class)->latest();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ActivityTask::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'completed'
            && $this->target_date
            && $this->target_date->isPast();
    }

    /**
     * Hitung progress aktivitas dari subtask:
     *   progress = round(done_count / total_count * 100)
     *
     * Bila aktivitas belum punya subtask (legacy / belum di-isi),
     * nilai progress yang sudah ada di kolom tidak diubah.
     *
     * Return array ringkasan untuk dipakai caller (logging, response, dsb).
     */
    public function recalculateProgress(): array
    {
        $row = $this->tasks()
            ->selectRaw('COUNT(*) as total, SUM(is_done = 1) as done')
            ->first();

        $total = (int) ($row->total ?? 0);
        $done  = (int) ($row->done ?? 0);

        if ($total === 0) {
            return [
                'total'       => 0,
                'done'        => 0,
                'percent'     => (int) $this->progress,
                'changed'     => false,
                'old_status'  => $this->status,
                'new_status'  => $this->status,
            ];
        }

        $percent  = (int) round($done / $total * 100);
        $newStatus = ActivityStatus::fromProgress($percent)->value;
        $oldStatus = $this->status;
        $oldProgress = (int) $this->progress;

        $this->fill([
            'progress'     => $percent,
            'status'       => $newStatus,
            'completed_at' => $newStatus === ActivityStatus::Completed->value ? ($this->completed_at ?: now()) : null,
        ])->save();

        return [
            'total'       => $total,
            'done'        => $done,
            'percent'     => $percent,
            'changed'     => $oldProgress !== $percent || $oldStatus !== $newStatus,
            'old_status'  => $oldStatus,
            'new_status'  => $newStatus,
            'old_percent' => $oldProgress,
        ];
    }
}
