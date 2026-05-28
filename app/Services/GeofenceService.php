<?php

namespace App\Services;

use App\Enums\AttendanceEventResult;
use App\Enums\AttendanceEventType;
use App\Models\AttendanceEvent;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * BRD FR-005 Radius hard block + audit log.
 *
 * Mode dikontrol via config('movadone.attendance.geofence_mode'):
 *   - 'off'     : tidak validasi (legacy)
 *   - 'warning' : catat + notif, JANGAN tolak
 *   - 'block'   : tolak request out-of-radius (hard block)
 *
 * Service ini terpisah dari controller dan tidak menyentuh skema lama.
 */
class GeofenceService
{
    public function __construct(private readonly Request $request) {}

    /**
     * Hitung & evaluasi sebuah event attendance. Tidak menulis ke DB.
     *
     * @return array{
     *   distance: int|null,
     *   in_radius: bool|null,
     *   accuracy: int|null,
     *   result: AttendanceEventResult,
     *   reason: string|null,
     *   blocked: bool,
     *   bypassed: bool,
     * }
     */
    public function evaluate(
        User $user,
        Project $project,
        ?float $lat,
        ?float $lng,
        ?int $accuracy = null,
    ): array {
        $mode = (string) config('movadone.attendance.geofence_mode', 'warning');
        $maxAcc = (int) config('movadone.attendance.gps_accuracy_max_m', 100);

        $distance = $project->distanceMetersTo($lat, $lng);
        $inRadius = $distance !== null && $distance <= $project->radius_m;

        // Default
        $result   = AttendanceEventResult::Allowed;
        $reason   = null;
        $blocked  = false;
        $bypassed = false;

        if ($mode === 'off') {
            return $this->payload($distance, $inRadius, $accuracy, $result, $reason, $blocked, $bypassed);
        }

        // Cek GPS tersedia
        if ($lat === null || $lng === null) {
            $result = AttendanceEventResult::BlockedNoGps;
            $reason = 'Lokasi GPS belum terdeteksi. Aktifkan izin lokasi.';
            $blocked = ($mode === 'block');
            return $this->payload($distance, $inRadius, $accuracy, $result, $reason, $blocked, $bypassed);
        }

        // Cek akurasi GPS
        if ($accuracy !== null && $accuracy > $maxAcc) {
            $result = AttendanceEventResult::BlockedLowAccuracy;
            $reason = "Akurasi GPS terlalu rendah ({$accuracy}m). Pindah ke area terbuka & coba lagi.";
            $blocked = ($mode === 'block');
            return $this->payload($distance, $inRadius, $accuracy, $result, $reason, $blocked, $bypassed);
        }

        // Cek radius
        if (! $inRadius) {
            $over = max(0, ($distance ?? 0) - (int) $project->radius_m);
            $reason = "Anda berada {$over} m di luar radius lokasi absen (jarak {$distance} m, radius {$project->radius_m} m).";

            if ($user->bypass_geofence) {
                $bypassed = true;
                $result   = AttendanceEventResult::Allowed;
            } else {
                $result  = AttendanceEventResult::BlockedOutOfRadius;
                $blocked = ($mode === 'block');
            }
        }

        return $this->payload($distance, $inRadius, $accuracy, $result, $reason, $blocked, $bypassed);
    }

    /** Catat percobaan event ke audit log (selalu, sukses & gagal). */
    public function logAttempt(
        User $user,
        Project $project,
        AttendanceEventType $type,
        ?int $attendanceId,
        array $eval,
        ?float $lat,
        ?float $lng,
    ): AttendanceEvent {
        return AttendanceEvent::create([
            'user_id'       => $user->id,
            'project_id'    => $project->id,
            'attendance_id' => $attendanceId,
            'event_type'    => $type->value,
            'occurred_at'   => now(),
            'latitude'      => $lat,
            'longitude'     => $lng,
            'accuracy_m'    => $eval['accuracy'],
            'distance_m'    => $eval['distance'],
            'result'        => $eval['result']->value,
            'reason'        => $eval['reason'],
            'user_agent'    => substr((string) $this->request->userAgent(), 0, 255),
            'ip'            => $this->request->ip(),
        ]);
    }

    private function payload(
        ?int $distance,
        ?bool $inRadius,
        ?int $accuracy,
        AttendanceEventResult $result,
        ?string $reason,
        bool $blocked,
        bool $bypassed,
    ): array {
        return [
            'distance'  => $distance,
            'in_radius' => $inRadius,
            'accuracy'  => $accuracy,
            'result'    => $result,
            'reason'    => $reason,
            'blocked'   => $blocked,
            'bypassed'  => $bypassed,
        ];
    }
}
