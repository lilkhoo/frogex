<?php

namespace App\Enums;

enum ActivityStatus: string
{
    case Planned    = 'planned';
    case InProgress = 'in_progress';
    case Completed  = 'completed';
    case Delayed    = 'delayed';

    public function label(): string
    {
        return match ($this) {
            self::Planned    => 'Direncanakan',
            self::InProgress => 'Dikerjakan',
            self::Completed  => 'Selesai',
            self::Delayed    => 'Terlambat',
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
}
