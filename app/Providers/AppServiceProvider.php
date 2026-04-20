<?php

namespace App\Providers;

use App\Contracts\Notifications\BidNotifierInterface;
use App\Contracts\Repositories\BidRepositoryInterface;
use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Contracts\Services\BidServiceInterface;
use App\Models\Bid;
use App\Models\Project;
use App\Models\User;
use App\Notifications\NullBidNotifier;
use App\Repositories\EloquentBidRepository;
use App\Repositories\EloquentProjectRepository;
use App\Services\BidService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BidRepositoryInterface::class, EloquentBidRepository::class);
        $this->app->bind(ProjectRepositoryInterface::class, EloquentProjectRepository::class);
        $this->app->bind(BidServiceInterface::class, BidService::class);
        $this->app->bind(BidNotifierInterface::class, NullBidNotifier::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        Model::preventLazyLoading(! app()->isProduction());

        Relation::enforceMorphMap([
            'bid' => Bid::class,
            'freelancer' => User::class,
            'project' => Project::class,
        ]);

        Gate::define('viewFounderStats', fn (User $user): bool => $user->is_founder);
        Gate::define('viewBid', fn (User $user, Bid $bid): bool => in_array($user->id, [$bid->freelancer_id, $bid->project->client_id], true));
        Gate::define('manageBid', fn (User $user, Bid $bid): bool => $user->id === $bid->project->client_id);
    }
}
