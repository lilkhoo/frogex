<?php

namespace App\Console\Commands;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MarkAbsentees extends Command
{
    protected $signature = 'mknfroge:mark-absentees
                            {--date= : Override tanggal target (Y-m-d), default kemarin}';

    protected $description = 'Tandai karyawan tidak hadir (Absent) jika kemarin tidak check-in dan tidak punya pengajuan disetujui';

    public function handle(): int
    {
        $target = $this->option('date')
            ? \Carbon\Carbon::parse($this->option('date'))
            : today()->subDay();

        $this->info("Marking absentees for {$target->toDateString()}...");

        $created = 0;

        DB::transaction(function () use ($target, &$created) {
            $projects = Project::where('status', 'active')
                ->where(function ($q) use ($target) {
                    $q->whereNull('start_date')->orWhere('start_date', '<=', $target);
                })
                ->where(function ($q) use ($target) {
                    $q->whereNull('end_date')->orWhere('end_date', '>=', $target);
                })
                ->with('users:id')
                ->get();

            foreach ($projects as $project) {
                $userIds = $project->users->pluck('id');
                if ($userIds->isEmpty()) continue;

                $existing = Attendance::where('project_id', $project->id)
                    ->whereDate('date', $target)
                    ->whereIn('user_id', $userIds)
                    ->pluck('user_id')
                    ->all();

                $missing = $userIds->diff($existing);
                foreach ($missing as $userId) {
                    Attendance::create([
                        'user_id'    => $userId,
                        'project_id' => $project->id,
                        'date'       => $target->toDateString(),
                        'status'     => AttendanceStatus::Absent->value,
                    ]);
                    $created++;
                }
            }
        });

        $this->info("Done. Created {$created} absent records.");

        return self::SUCCESS;
    }
}
