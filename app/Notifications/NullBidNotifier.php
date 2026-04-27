<?php

namespace App\Notifications;

use App\Contracts\Notifications\BidNotifierInterface;
use App\Models\Bid;

class NullBidNotifier implements BidNotifierInterface
{
    public function bidCreated(Bid $bid): void {}

    public function bidAccepted(Bid $bid): void {}

    public function bidRejected(Bid $bid): void {}

    public function bidsAutomaticallyRejected(iterable $bids): void {}
}
