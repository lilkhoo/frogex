<?php

namespace App\Enums;

enum SalesTargetStatus: string
{
    case Draft     = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft     => 'Draft',
            self::Published => 'Dipublikasikan',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
