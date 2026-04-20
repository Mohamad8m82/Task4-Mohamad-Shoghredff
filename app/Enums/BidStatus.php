<?php

namespace App\Enums;

enum BidStatus: string
{
    case PENDING = 'pending';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';

    public function isAccepted(): bool
    {
        return $this === self::ACCEPTED;
    }
}
