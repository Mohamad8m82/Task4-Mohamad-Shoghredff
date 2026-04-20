<?php

namespace App\Contracts\Notifications;

use App\Models\Bid;

interface BidNotifierInterface
{
    public function bidCreated(Bid $bid): void;

    public function bidAccepted(Bid $bid): void;

    public function bidRejected(Bid $bid): void;
}
