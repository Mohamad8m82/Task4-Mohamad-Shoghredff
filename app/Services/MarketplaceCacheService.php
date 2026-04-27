<?php

namespace App\Services;

use App\Support\MarketplaceCacheKeys;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

class MarketplaceCacheService
{
    private const LIST_TTL_MINUTES = 5;

    public function rememberOpenProjects(array $filters, Closure $callback): LengthAwarePaginator
    {
        return Cache::remember(
            MarketplaceCacheKeys::openProjectsIndex(
                $this->hashContext($filters),
                $this->currentVersion(MarketplaceCacheKeys::openProjectsVersion()),
            ),
            now()->addMinutes(self::LIST_TTL_MINUTES),
            $callback,
        );
    }

    public function rememberFreelancers(array $filters, Closure $callback): LengthAwarePaginator
    {
        return Cache::remember(
            MarketplaceCacheKeys::freelancersIndex(
                $this->hashContext($filters),
                $this->currentVersion(MarketplaceCacheKeys::freelancersVersion()),
            ),
            now()->addMinutes(self::LIST_TTL_MINUTES),
            $callback,
        );
    }

    public function invalidateOpenProjects(): void
    {
        $this->bumpVersion(MarketplaceCacheKeys::openProjectsVersion());
    }

    public function invalidateFreelancers(): void
    {
        $this->bumpVersion(MarketplaceCacheKeys::freelancersVersion());
    }

    public function cacheFreelancerRating(int $freelancerId, ?float $averageRating): void
    {
        Cache::put(
            MarketplaceCacheKeys::freelancerRating($freelancerId),
            ['average' => $averageRating],
            now()->addDay(),
        );
    }

    private function hashContext(array $filters): string
    {
        $context = array_merge($filters, [
            'page' => (int) request()->query('page', 1),
        ]);

        return sha1(json_encode(Arr::sortRecursive($context), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function currentVersion(string $key): int
    {
        $version = Cache::get($key);

        if (is_int($version)) {
            return $version;
        }

        Cache::forever($key, 1);

        return 1;
    }

    private function bumpVersion(string $key): void
    {
        Cache::forever($key, $this->currentVersion($key) + 1);
    }
}
