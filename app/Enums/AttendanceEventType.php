<?php

namespace App\Enums;

enum AttendanceEventType: string
{
    case CheckIn  = 'check_in';
    case BreakIn  = 'break_in';
    case BreakOut = 'break_out';
    case CheckOut = 'check_out';

    public function label(): string
    {
        return match ($this) {
            self::CheckIn  => 'Check-in',
            self::BreakIn  => 'Mulai Istirahat',
            self::BreakOut => 'Selesai Istirahat',
            self::CheckOut => 'Check-out',
        };
    }
}
