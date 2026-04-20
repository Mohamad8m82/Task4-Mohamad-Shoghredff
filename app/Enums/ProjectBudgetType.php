<?php

namespace App\Enums;

enum ProjectBudgetType: string
{
    case FIXED = 'fixed';
    case HOURLY = 'hourly';

    public function isHourly(): bool
    {
        return $this === self::HOURLY;
    }
}
