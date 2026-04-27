<?php

namespace App\Repositories;

use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Models\Project;
use App\Services\MarketplaceCacheService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CachedProjectRepository implements ProjectRepositoryInterface
{
    public function __construct(
        private readonly EloquentProjectRepository $projects,
        private readonly MarketplaceCacheService $cache,
    ) {}

    public function paginateOpen(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->cache->rememberOpenProjects(
            $filters,
            fn (): LengthAwarePaginator => $this->projects->paginateOpen($filters, $perPage),
        );
    }

    public function findDetails(Project|int $project): Project
    {
        return $this->projects->findDetails($project);
    }
}
