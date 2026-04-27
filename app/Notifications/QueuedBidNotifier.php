<?php

namespace App\Notifications;

use App\Contracts\Notifications\BidNotifierInterface;
use App\Jobs\SendBidAcceptedEmailJob;
use App\Jobs\SendBidRejectedEmailJob;
use App\Models\Bid;

class QueuedBidNotifier implements BidNotifierInterface
{
    public function bidCreated(Bid $bid): void
    {
        // The performance upgrade only requires queued emails for project publishing
        // and the acceptance/rejection workflow, so bid creation remains unchanged.
    }

    public function bidAccepted(Bid $bid): void
    {
        SendBidAcceptedEmailJob::dispatch($bid->getKey());
    }

    public function bidRejected(Bid $bid): void
    {
        // Manual bid rejection is not part of the required email workflow.
    }

    public function bidsAutomaticallyRejected(iterable $bids): void
    {
        foreach ($bids as $bid) {
            $bidId = $bid instanceof Bid ? $bid->getKey() : (int) $bid;

            SendBidRejectedEmailJob::dispatch($bidId);
        }
    }
}
