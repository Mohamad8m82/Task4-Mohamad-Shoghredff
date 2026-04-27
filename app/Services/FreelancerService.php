<?php

namespace App\Services;

use App\Enums\AvailabilityStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FreelancerService
{
    public function __construct(
        private readonly MarketplaceCacheService $cache,
    ) {}

    public function paginateDirectory(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->cache->rememberFreelancers($filters, function () use ($filters, $perPage): LengthAwarePaginator {
            return User::query()
                ->freelancers()
                ->active()
                ->verified()
                ->with([
                    'city.country',
                    'freelancerProfile',
                ])
                ->withAvg('receivedReviews', 'rating')
                ->withCount([
                    'awardedProjects as projects_count',
                ])
                ->when($filters['available_now'] ?? false, fn (Builder $query) => $query->availableNow())
                ->when(($filters['sort'] ?? null) === 'top_rated', fn (Builder $query) => $query->topRated(), fn (Builder $query) => $query->latest())
                ->paginate($perPage)
                ->withQueryString();
        });
    }

    public function findDetails(User|int $freelancer): User
    {
        $freelancerId = $freelancer instanceof User ? $freelancer->getKey() : $freelancer;

        return User::query()
            ->freelancers()
            ->active()
            ->verified()
            ->with([
                'city.country',
                'freelancerProfile.skills',
                'receivedReviews.client',
            ])
            ->withAvg('receivedReviews', 'rating')
            ->withCount([
                'awardedProjects as projects_count',
            ])
            ->findOrFail($freelancerId);
    }

    public function current(User $user): User
    {
        return User::query()
            ->with([
                'city.country',
                'freelancerProfile.skills',
                'receivedReviews.client',
            ])
            ->withAvg('receivedReviews', 'rating')
            ->findOrFail($user->getKey());
    }

    public function updateProfile(User $user, array $payload): User
    {
        DB::transaction(function () use ($user, $payload): void {
            $profile = $user->freelancerProfile()->firstOrCreate([], [
                'bio' => '',
                'hourly_rate' => 0,
                'phone' => '+0',
                'availability_status' => AvailabilityStatus::UNAVAILABLE,
            ]);

            if (isset($payload['avatar'])) {
                if ($profile->avatar_path !== null) {
                    Storage::disk('public')->delete($profile->avatar_path);
                }

                $payload['avatar_path'] = $payload['avatar']->store('freelancers/avatars', 'public');
            }

            unset($payload['avatar']);

            $profile->fill($payload)->save();
        });

        $this->cache->invalidateFreelancers();

        return $this->current($user);
    }

    public function syncSkills(User $user, array $payload): User
    {
        DB::transaction(function () use ($user, $payload): void {
            $user->freelancerProfile()->firstOrCreate([], [
                'bio' => '',
                'hourly_rate' => 0,
                'phone' => '+0',
                'availability_status' => AvailabilityStatus::UNAVAILABLE,
            ]);

            $syncPayload = collect($payload['skills'])
                ->mapWithKeys(fn (array $skill): array => [
                    $skill['skill_id'] => [
                        'years_of_experience' => $skill['years_of_experience'],
                    ],
                ])
                ->all();

            $user->skills()->sync($syncPayload);

            $skillNames = $user->skills()->pluck('name')->values()->all();

            $user->freelancerProfile()->updateOrCreate([], [
                'skills_summary' => $skillNames,
            ]);
        });

        $this->cache->invalidateFreelancers();

        return $this->current($user);
    }
}
