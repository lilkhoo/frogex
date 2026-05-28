<?php

namespace App\Console\Commands;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * BRD FR-003 edge-case: break_in tapi lupa break_out → auto-close pada
 * jam tutup kerja proyek; status berubah ke 'incomplete_break' dan
 * seluruh durasi sampai work_end dihitung sebagai overbreak.
 *
 * Dijadwalkan tiap 15 menit setelah jam 17:00 di Kernel.php.
 */
class CloseIncompleteBreaks extends Command
{
    protected $signature = 'movadone:close-incomplete-breaks';

    protected $description = 'Auto-close attendance yang masih on_break setelah work_end proyek.';

    public function handle(): int
    {
        $now = now();
        $maxBreak = (int) config('movadone.attendance.break_max_minutes', 60);

        $count = 0;

        Attendance::with('project:id,work_end')
            ->whereNotNull('break_in_at')
            ->whereNull('break_out_at')
            ->whereDate('date', today())
            ->chunkById(200, function ($chunk) use (&$count, $now, $maxBreak) {
                foreach ($chunk as $att) {
                    $workEnd = $att->project?->work_end ?: '17:00';
                    $cutoff = Carbon::parse($att->date->toDateString() . ' ' . $workEnd);

                    if ($now->lessThan($cutoff)) {
                        // Belum waktunya tutup
                        continue;
                    }

                    $duration  = (int) $att->break_in_at->diffInMinutes($cutoff);
                    $overbreak = max(0, $duration - $maxBreak);

                    $att->fill([
                        'break_out_at'        => $cutoff,
                        'total_break_minutes' => $duration,
                        'overbreak_minutes'   => $overbreak,
                        'status'              => AttendanceStatus::IncompleteBreak->value,
                    ])->save();

                    $count++;
                }
            });

        $this->info("Auto-close selesai. {$count} attendance ditutup sebagai incomplete_break.");

        return self::SUCCESS;
    }
}
