<?php

namespace App\Services;

use App\Contracts\Notifications\BidNotifierInterface;
use App\Contracts\Repositories\BidRepositoryInterface;
use App\Contracts\Services\BidServiceInterface;
use App\Enums\BidStatus;
use App\Enums\ProjectStatus;
use App\Models\Bid;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BidService implements BidServiceInterface
{
    public function __construct(
        private readonly BidRepositoryInterface $bids,
        private readonly BidNotifierInterface $notifier,
        private readonly AttachmentService $attachments,
        private readonly MarketplaceCacheService $cache,
    ) {}

    public function create(Project $project, User $freelancer, array $payload): Bid
    {
        $bid = DB::transaction(function () use ($project, $freelancer, $payload): Bid {
            $bid = $this->bids->create([
                'project_id' => $project->getKey(),
                'freelancer_id' => $freelancer->getKey(),
                'proposed_amount' => $payload['proposed_amount'],
                'cover_letter' => $payload['cover_letter'],
                'delivery_days' => $payload['delivery_days'],
                'status' => BidStatus::PENDING,
            ]);

            $this->attachments->storeUploadedFiles($bid, $payload['attachments'] ?? []);

            return $bid;
        });

        $this->notifier->bidCreated($bid);

        return $this->bids->findDetails($bid);
    }

    public function accept(Bid $bid): Bid
    {
        if ($bid->status !== BidStatus::PENDING) {
            throw ValidationException::withMessages([
                'bid' => 'Only pending bids can be accepted.',
            ]);
        }

        [$acceptedBid, $rejectedBids] = DB::transaction(function () use ($bid): array {
            $acceptedBid = $this->bids->markAccepted($bid);

            $rejectedBids = $this->bids->rejectOtherProjectBids($acceptedBid);

            $acceptedBid->project->update([
                'status' => ProjectStatus::IN_PROGRESS,
            ]);

            return [$acceptedBid, $rejectedBids];
        });

        $this->cache->invalidateOpenProjects();
        $this->notifier->bidAccepted($acceptedBid);
        $this->notifier->bidsAutomaticallyRejected($rejectedBids);

        return $this->bids->findDetails($acceptedBid);
    }

    public function reject(Bid $bid): Bid
    {
        if ($bid->status !== BidStatus::PENDING) {
            throw ValidationException::withMessages([
                'bid' => 'Only pending bids can be rejected.',
            ]);
        }

        $rejectedBid = DB::transaction(fn (): Bid => $this->bids->markRejected($bid));

        $this->notifier->bidRejected($rejectedBid);

        return $this->bids->findDetails($rejectedBid);
    }
}
