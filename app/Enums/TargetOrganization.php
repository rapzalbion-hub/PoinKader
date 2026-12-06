<?php

namespace App\Enums;

enum TargetOrganization: string
{
    case IPNU = 'IPNU';
    case IPPNU = 'IPPNU';
    case Gabungan = 'GABUNGAN';

    public function label(): string
    {
        return match ($this) {
            self::IPNU => 'Khusus IPNU',
            self::IPPNU => 'Khusus IPPNU',
            self::Gabungan => 'Gabungan IPNU & IPPNU',
        };
    }

    public function allowsOrganization(Organization|string $organization): bool
    {
        $orgValue = $organization instanceof Organization ? $organization->value : $organization;

        return $this === self::Gabungan || $this->value === $orgValue;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
