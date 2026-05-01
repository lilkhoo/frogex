<?php

namespace App\Console\Commands;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityLog;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FlagDelayedActivities extends Command
{
    protected $signature = 'mknfroge:flag-delayed';

    protected $description = 'Tandai aktivitas yang lewat target_date dan belum completed sebagai DELAYED';

    public function handle(): int
    {
        $today = today();
        $count = 0;

        DB::transaction(function () use ($today, &$count) {
            $activities = Activity::whereIn('status', [ActivityStatus::Planned->value, ActivityStatus::InProgress->value])
                ->whereDate('target_date', '<', $today)
                ->with('project:id,name', 'assignee:id,name')
                ->get();

            foreach ($activities as $activity) {
                $oldStatus = $activity->status;
                $activity->status = ActivityStatus::Delayed->value;
                $activity->save();

                ActivityLog::create([
                    'activity_id' => $activity->id,
                    'action'      => 'delayed_flag',
                    'from_value'  => $oldStatus,
                    'to_value'    => ActivityStatus::Delayed->value,
                    'note'        => 'Auto-flagged karena lewat target_date',
                ]);

                if ($activity->assigned_to) {
                    NotificationService::push(
                        $activity->assigned_to,
                        'activity.delayed',
                        'Aktivitas terlambat',
                        "Aktivitas \"{$activity->title}\" sudah lewat tenggat dan belum selesai.",
                        route('activities.show', [$activity->project_id, $activity->id])
                    );
                }

                $count++;
            }
        });

        $this->info("Flagged {$count} activities as delayed.");
        return self::SUCCESS;
    }
}
