<?php

namespace App\Repositories;

use App\Contracts\Repositories\BidRepositoryInterface;
use App\Enums\BidStatus;
use App\Models\Bid;
use Illuminate\Support\Collection;

class EloquentBidRepository implements BidRepositoryInterface
{
    public function findDetails(Bid|int $bid): Bid
    {
        $bidId = $bid instanceof Bid ? $bid->getKey() : $bid;

        return Bid::query()
            ->with([
                'attachments',
                'freelancer.freelancerProfile',
                'project.client',
            ])
            ->findOrFail($bidId);
    }

    public function create(array $attributes): Bid
    {
        return Bid::query()->create($attributes);
    }

    public function markAccepted(Bid $bid): Bid
    {
        $bid->forceFill([
            'status' => BidStatus::ACCEPTED,
            'accepted_at' => now(),
            'rejected_at' => null,
        ])->save();

        return $bid->refresh();
    }

    public function markRejected(Bid $bid): Bid
    {
        $bid->forceFill([
            'status' => BidStatus::REJECTED,
            'rejected_at' => $bid->rejected_at ?? now(),
        ])->save();

        return $bid->refresh();
    }

    public function rejectOtherProjectBids(Bid $acceptedBid): Collection
    {
        $query = Bid::query()
            ->where('project_id', $acceptedBid->project_id)
            ->whereKeyNot($acceptedBid->getKey())
            ->where('status', BidStatus::PENDING);

        $rejectedBidIds = $query->pluck('id');

        if ($rejectedBidIds->isEmpty()) {
            return collect();
        }

        Bid::query()
            ->whereKey($rejectedBidIds)
            ->update([
                'status' => BidStatus::REJECTED,
                'rejected_at' => now(),
                'updated_at' => now(),
            ]);

        return Bid::query()->whereKey($rejectedBidIds)->get();
    }
}
