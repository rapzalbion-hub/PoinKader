<?php

namespace App\Enums;

enum PointTransactionType: string
{
    case Earn = 'EARN';
    case Adjustment = 'ADJUSTMENT';
    case Reversal = 'REVERSAL';

    public function label(): string
    {
        return match ($this) {
            self::Earn => 'Perolehan Poin',
            self::Adjustment => 'Penyesuaian Manual',
            self::Reversal => 'Koreksi / Pembalikan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Earn => 'success',
            self::Adjustment => 'info',
            self::Reversal => 'danger',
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
