<?php

namespace App\Contracts\Services;

use App\Models\Bid;
use App\Models\Project;
use App\Models\User;

interface BidServiceInterface
{
    public function create(Project $project, User $freelancer, array $payload): Bid;

    public function accept(Bid $bid): Bid;

    public function reject(Bid $bid): Bid;
}
