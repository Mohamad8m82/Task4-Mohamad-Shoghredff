<?php

namespace App\Repositories;

use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentProjectRepository implements ProjectRepositoryInterface
{
    public function paginateOpen(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return Project::query()
            ->open()
            ->with([
                'client',
                'tags',
            ])
            ->withCount('bids')
            ->withAvg('reviews', 'rating')
            ->when($filters['min_budget'] ?? null, fn ($query, $amount) => $query->minimumBudget($amount))
            ->when($filters['this_month'] ?? false, fn ($query) => $query->publishedThisMonth())
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findDetails(Project|int $project): Project
    {
        $projectId = $project instanceof Project ? $project->getKey() : $project;

        return Project::query()
            ->with([
                'attachments',
                'bids.attachments',
                'bids.freelancer.freelancerProfile',
                'client.city.country',
                'reviews.client',
                'tags',
            ])
            ->withCount('bids')
            ->withAvg('reviews', 'rating')
            ->findOrFail($projectId);
    }
}
