<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\MarketplaceCacheService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class RecalculateFreelancerRatingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $freelancerId,
    ) {
        $this->afterCommit();
        $this->onQueue('analytics');
    }

    public function handle(MarketplaceCacheService $cache): void
    {
        $freelancer = User::query()->find($this->freelancerId);

        if (! $freelancer) {
            return;
        }

        $averageRating = $freelancer->receivedReviews()->avg('rating');

        $cache->cacheFreelancerRating(
            $freelancer->getKey(),
            $averageRating === null ? null : round((float) $averageRating, 1),
        );

        $cache->invalidateFreelancers();
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping("freelancer-rating:{$this->freelancerId}"))
                ->releaseAfter(10)
                ->expireAfter(120),
        ];
    }
}
