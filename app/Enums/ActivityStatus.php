<?php

namespace App\Enums;

enum ActivityStatus: string
{
    case Planned    = 'planned';
    case InProgress = 'in_progress';
    case Completed  = 'completed';
    case Delayed    = 'delayed';
    case Cancelled  = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned    => 'Direncanakan',
            self::InProgress => 'Dikerjakan',
            self::Completed  => 'Selesai',
            self::Delayed    => 'Terlambat',
            self::Cancelled  => 'Dibatalkan',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromProgress(int $progress): self
    {
        return match (true) {
            $progress <= 0   => self::Planned,
            $progress >= 100 => self::Completed,
            default          => self::InProgress,
        };
    }

    /**
     * Status yang ikut dihitung di denominator progress proyek (BRD FR-001).
     * 'cancelled' di-exclude.
     */
    public static function activeForProgress(): array
    {
        return [
            self::Planned->value,
            self::InProgress->value,
            self::Completed->value,
            self::Delayed->value,
        ];
    }

    /**
     * Status yang dianggap "selesai".
     */
    public static function completedValues(): array
    {
        return [self::Completed->value];
    }
}
