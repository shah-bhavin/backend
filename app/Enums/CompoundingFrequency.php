<?php

namespace App\Enums;

enum CompoundingFrequency: string
{
    case Simple = 'simple';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';

    public function label(): string
    {
        return match ($this) {
            self::Simple => 'Simple Interest',
            self::Monthly => 'Monthly Compounding',
            self::Quarterly => 'Quarterly Compounding',
        };
    }

    public function periodsPerYear(): int
    {
        return match ($this) {
            self::Simple => 1,
            self::Monthly => 12,
            self::Quarterly => 4,
        };
    }
}