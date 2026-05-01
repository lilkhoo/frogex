<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Sick    = 'sick';
    case Leave   = 'leave';
    case Absent  = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Sick    => 'Sakit',
            self::Leave   => 'Izin / Cuti',
            self::Absent  => 'Tidak Hadir',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
