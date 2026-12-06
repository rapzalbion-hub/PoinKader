<?php

namespace App\Enums;

enum Organization: string
{
    case IPNU = 'IPNU';
    case IPPNU = 'IPPNU';

    public function label(): string
    {
        return match ($this) {
            self::IPNU => 'IPNU',
            self::IPPNU => 'IPPNU',
        };
    }

    public function fullName(): string
    {
        return match ($this) {
            self::IPNU => 'Ikatan Pelajar Nahdlatul Ulama',
            self::IPPNU => 'Ikatan Pelajar Putri Nahdlatul Ulama',
        };
    }

    public function defaultGender(): string
    {
        return match ($this) {
            self::IPNU => 'L',
            self::IPPNU => 'P',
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
