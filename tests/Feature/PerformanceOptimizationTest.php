<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\Project;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_index_uses_fewer_queries_than_the_naive_n_plus_one_approach(): void
    {
        $this->seed(DatabaseSeeder::class);

        Model::preventLazyLoading(false);

        try {
            $naiveQueryCount = $this->countQueries(function (): void {
                $projects = Project::query()->open()->take(12)->get();

                foreach ($projects as $project) {
                    $project->client->full_name;
                    $project->bids->count();
                    $project->reviews->avg('rating');
                    $project->tags->pluck('name');
                }
            });
        } finally {
            Model::preventLazyLoading(! app()->isProduction());
        }

        $optimizedQueryCount = $this->countQueries(function (): void {
            $this->getJson('/api/projects')->assertOk();
        });

        $this->assertGreaterThan($optimizedQueryCount, $naiveQueryCount);
        $this->assertLessThanOrEqual(5, $optimizedQueryCount);
    }

    public function test_bid_details_only_lazy_load_heavy_context_for_accepted_bids(): void
    {
        $this->seed(DatabaseSeeder::class);

        $acceptedBid = Bid::query()->accepted()->firstOrFail();
        $pendingBid = Bid::query()->pending()->firstOrFail();

        $acceptedQueryCount = $this->countQueries(function () use ($acceptedBid): void {
            Sanctum::actingAs($acceptedBid->project->client);

            $this->getJson("/api/bids/{$acceptedBid->id}")
                ->assertOk()
                ->assertJsonPath('data.accepted_project_context.attachments.0.name', $acceptedBid->project->attachments->first()->original_name);
        });

        $pendingQueryCount = $this->countQueries(function () use ($pendingBid): void {
            Sanctum::actingAs($pendingBid->project->client);

            $this->getJson("/api/bids/{$pendingBid->id}")
                ->assertOk()
                ->assertJsonMissingPath('data.accepted_project_context');
        });

        $this->assertGreaterThan($pendingQueryCount, $acceptedQueryCount);
    }

    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $count = count(DB::getQueryLog());

        DB::disableQueryLog();
        DB::flushQueryLog();

        return $count;
    }
}
