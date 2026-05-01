<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Project;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class CheckOutReminder extends Command
{
    protected $signature = 'mknfroge:checkout-reminder';

    protected $description = 'Reminder karyawan yang sudah check-in tapi belum check-out di akhir jam kerja';

    public function handle(): int
    {
        $today = today();
        $count = 0;

        $projects = Project::where('status', 'active')->get();

        foreach ($projects as $project) {
            // Reminder hanya jika sudah lewat work_end + 30 menit
            $cutoff = $today->copy()->setTimeFromTimeString($project->work_end)->addMinutes(30);
            if (now()->lt($cutoff)) continue;

            $pending = Attendance::where('project_id', $project->id)
                ->whereDate('date', $today)
                ->whereNotNull('check_in_at')
                ->whereNull('check_out_at')
                ->with('user:id,name')
                ->get();

            foreach ($pending as $att) {
                NotificationService::push(
                    $att->user_id,
                    'attendance.checkout_reminder',
                    'Reminder check-out',
                    "Anda belum check-out di proyek {$project->name}. Jangan lupa lakukan sebelum pulang.",
                    route('attendance.checkout.form', $project->id)
                );
                $count++;
            }
        }

        $this->info("Sent {$count} check-out reminders.");
        return self::SUCCESS;
    }
}
