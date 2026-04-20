<?php

namespace App\Enums;

enum AvailabilityStatus: string
{
    case AVAILABLE = 'available';
    case BUSY = 'busy';
    case UNAVAILABLE = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Available',
            self::BUSY => 'Busy',
            self::UNAVAILABLE => 'Unavailable',
        };
    }
}
