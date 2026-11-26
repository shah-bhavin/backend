<?php

namespace App\Enums;

enum PayoutType: string
{
    case Cumulative = 'cumulative';
    case NonCumulative = 'non_cumulative';

    public function label(): string
    {
        return match ($this) {
            self::Cumulative => 'Cumulative',
            self::NonCumulative => 'Non-Cumulative',
        };
    }
}