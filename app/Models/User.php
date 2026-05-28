<?php

namespace App\Models;

use App\Enums\InactiveReason;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'nik',
        'avatar_path',
        'is_super_admin',
        'is_active',
        'notify_email',
        'manager_id',
        'bypass_geofence',
        'inactive_reason',
        'deactivated_at',
        'deactivated_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'is_super_admin'    => 'boolean',
        'is_active'         => 'boolean',
        'notify_email'      => 'boolean',
        'bypass_geofence'   => 'boolean',
        'inactive_reason'   => InactiveReason::class,
        'deactivated_at'    => 'datetime',
    ];

    protected $appends = ['avatar_url'];

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_users')
            ->withPivot(['role', 'assigned_at'])
            ->withTimestamps();
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectUser::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function activitiesCreated(): HasMany
    {
        return $this->hasMany(Activity::class, 'created_by');
    }

    public function activitiesAssigned(): HasMany
    {
        return $this->hasMany(Activity::class, 'assigned_to');
    }

    public function manualRequests(): HasMany
    {
        return $this->hasMany(ManualRequest::class);
    }

    public function dailySalesEntries(): HasMany
    {
        return $this->hasMany(DailySalesEntry::class);
    }

    public function dailyKpiEntries(): HasMany
    {
        return $this->hasMany(DailyKpiEntry::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(AppNotification::class)->latest();
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }
        return Storage::disk('public')->url($this->avatar_path);
    }

    public function roleInProject(int|Project $project): ?string
    {
        $projectId = $project instanceof Project ? $project->id : $project;
        $pivot = $this->projects()->where('projects.id', $projectId)->first();
        return $pivot?->pivot?->role;
    }

    public function effectiveRoleInProject(int|Project $project): string
    {
        if ($this->is_super_admin) {
            return 'super_admin';
        }
        return $this->roleInProject($project) ?? 'guest';
    }

    public function isMemberOf(int|Project $project): bool
    {
        if ($this->is_super_admin) {
            return true;
        }
        return $this->roleInProject($project) !== null;
    }

    /* === BRD FR-002: Manager hierarchy ============================ */

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function isManager(): bool
    {
        return $this->reports()->exists();
    }

    public function managesUser(self|int $user): bool
    {
        $id = $user instanceof self ? $user->id : $user;
        return $this->reports()->whereKey($id)->exists();
    }

    /* === Status karyawan: audit trail =============================== */

    public function deactivator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'deactivated_by');
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeInactive(Builder $q): Builder
    {
        return $q->where('is_active', false);
    }
}
