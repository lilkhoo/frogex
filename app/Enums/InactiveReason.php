<?php

namespace App\Enums;

enum InactiveReason: string
{
    case Resigned   = 'resigned';
    case Terminated = 'terminated';
    case OnLeave    = 'on_leave';
    case Retired    = 'retired';
    case Other      = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Resigned   => 'Resign',
            self::Terminated => 'Diberhentikan',
            self::OnLeave    => 'Cuti Panjang',
            self::Retired    => 'Pensiun',
            self::Other      => 'Lainnya',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            fn (self $c) => ['value' => $c->value, 'label' => $c->label()],
            self::cases()
        );
    }
}
