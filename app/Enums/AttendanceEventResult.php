<?php

namespace App\Enums;

enum AttendanceEventResult: string
{
    case Allowed              = 'allowed';
    case BlockedOutOfRadius   = 'blocked_out_of_radius';
    case BlockedNoGps         = 'blocked_no_gps';
    case BlockedLowAccuracy   = 'blocked_low_accuracy';
    case BlockedBusinessRule  = 'blocked_business_rule';

    public function isBlocked(): bool
    {
        return $this !== self::Allowed;
    }
}
