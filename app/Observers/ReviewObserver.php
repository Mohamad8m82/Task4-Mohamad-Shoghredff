<?php

namespace App\Observers;

use App\Jobs\RecalculateFreelancerRatingJob;
use App\Models\Review;

class ReviewObserver
{
    public function created(Review $review): void
    {
        if ($review->reviewable_type !== 'freelancer') {
            return;
        }

        RecalculateFreelancerRatingJob::dispatch((int) $review->reviewable_id);
    }
}
