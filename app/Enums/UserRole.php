<?php

namespace App\Enums;

enum UserRole: string
{
    case AdminUtama = 'admin_utama';
    case Pengurus = 'pengurus';
    case Anggota = 'anggota';

    public function label(): string
    {
        return match ($this) {
            self::AdminUtama => 'Admin Utama',
            self::Pengurus => 'Pengurus',
            self::Anggota => 'Anggota',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::AdminUtama => 'admin.dashboard',
            self::Pengurus => 'pengurus.dashboard',
            self::Anggota => 'anggota.dashboard',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
