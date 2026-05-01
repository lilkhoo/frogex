<?php

namespace App\Enums;

enum ProjectRole: string
{
    case AdminProyek = 'admin_proyek';
    case Supervisor  = 'supervisor';
    case Karyawan    = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::AdminProyek => 'Admin Proyek',
            self::Supervisor  => 'Supervisor',
            self::Karyawan    => 'Karyawan',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function managerRoles(): array
    {
        return [self::AdminProyek->value, self::Supervisor->value];
    }
}
