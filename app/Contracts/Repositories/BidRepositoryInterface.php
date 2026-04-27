<?php

namespace App\Contracts\Repositories;

use App\Models\Bid;
use Illuminate\Support\Collection;

interface BidRepositoryInterface
{
    public function findDetails(Bid|int $bid): Bid;

    public function create(array $attributes): Bid;

    public function markAccepted(Bid $bid): Bid;

    public function markRejected(Bid $bid): Bid;

    public function rejectOtherProjectBids(Bid $acceptedBid): Collection;
}
