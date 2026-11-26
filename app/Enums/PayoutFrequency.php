<?php

namespace App\Enums;

enum PayoutFrequency: string
{
    case AtMaturity = 'at_maturity';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case HalfYearly = 'half_yearly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::AtMaturity => 'At Maturity',
            self::Monthly => 'Monthly',
            self::Quarterly => 'Quarterly',
            self::HalfYearly => 'Half-Yearly',
            self::Yearly => 'Yearly',
        };
    }
}