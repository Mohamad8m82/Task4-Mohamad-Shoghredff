<?php

namespace App\Enums;

enum UserRole: string
{
    case CLIENT = 'client';
    case FREELANCER = 'freelancer';

    public function label(): string
    {
        return match ($this) {
            self::CLIENT => 'Client',
            self::FREELANCER => 'Freelancer',
        };
    }
}
