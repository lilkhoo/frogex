<?php

namespace App\Enums;

enum ManualRequestType: string
{
    case Correction = 'correction';
    case Sick       = 'sick';
    case Leave      = 'leave';

    public function label(): string
    {
        return match ($this) {
            self::Correction => 'Koreksi Presensi',
            self::Sick       => 'Sakit',
            self::Leave      => 'Izin / Cuti',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
