<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present         = 'present';
    case Sick            = 'sick';
    case Leave           = 'leave';
    case Absent          = 'absent';
    case OnBreak         = 'on_break';
    case IncompleteBreak = 'incomplete_break';

    public function label(): string
    {
        return match ($this) {
            self::Present         => 'Hadir',
            self::Sick            => 'Sakit',
            self::Leave           => 'Izin / Cuti',
            self::Absent          => 'Tidak Hadir',
            self::OnBreak         => 'Sedang Istirahat',
            self::IncompleteBreak => 'Istirahat Tidak Selesai',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
