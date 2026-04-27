<?php

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Jobs\RecalculateFreelancerRatingJob;
use App\Jobs\SendBidAcceptedEmailJob;
use App\Jobs\SendBidRejectedEmailJob;
use App\Jobs\SendProjectPublishedEmailJob;
use App\Models\Bid;
use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use App\Services\MarketplaceCacheService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScalabilityUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_projects_index_is_cached_and_invalidated_after_creating_a_project(): void
    {
        Config::set('cache.default', 'array');
        Cache::flush();
        Queue::fake();

        $this->seed(DatabaseSeeder::class);

        $firstQueryCount = $this->countQueries(fn () => $this->getJson('/api/projects')->assertOk());
        $secondQueryCount = $this->countQueries(fn () => $this->getJson('/api/projects')->assertOk());

        $this->assertLessThan($firstQueryCount, $secondQueryCount);

        $client = User::query()->clients()->firstOrFail();
        $tags = Tag::query()->take(2)->pluck('id')->all();

        Sanctum::actingAs($client);

        $title = 'Cached project invalidation verification';

        $this->postJson('/api/projects', [
            'title' => $title,
            'description' => str_repeat('Detailed project scope for cache invalidation. ', 3),
            'budget_type' => 'fixed',
            'fixed_budget' => 1800,
            'deadline_at' => now()->addDays(14)->toDateString(),
            'tags' => $tags,
        ])->assertCreated();

        $this->getJson('/api/projects')
            ->assertOk()
            ->assertJsonPath('data.0.title', $title);
    }

    public function test_available_freelancers_cache_is_invalidated_when_availability_changes(): void
    {
        Config::set('cache.default', 'array');
        Cache::flush();

        $freelancer = User::factory()->freelancer()->create();
        FreelancerProfile::factory()->create([
            'user_id' => $freelancer->id,
            'availability_status' => AvailabilityStatus::BUSY,
            'skills_summary' => ['Laravel'],
        ]);

        $this->getJson('/api/freelancers?available_now=true')
            ->assertOk()
            ->assertJsonMissingPath('data.0.id');

        Sanctum::actingAs($freelancer);

        $this->putJson('/api/profile', [
            'bio' => str_repeat('Experienced backend freelancer. ', 2),
            'hourly_rate' => 45,
            'phone' => '+962790000000',
            'availability_status' => 'available',
            'portfolio_links' => ['https://example.com/portfolio'],
        ])->assertOk();

        $this->getJson('/api/freelancers?available_now=true')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $freelancer->id,
                'name' => $freelancer->full_name,
            ]);
    }

    public function test_project_publish_and_bid_acceptance_dispatch_background_email_jobs(): void
    {
        Queue::fake();

        $client = User::factory()->client()->create();
        $tags = Tag::factory()->count(2)->create();

        Sanctum::actingAs($client);

        $projectResponse = $this->postJson('/api/projects', [
            'title' => 'Queue driven project notification',
            'description' => str_repeat('Detailed project scope for queue notifications. ', 3),
            'budget_type' => 'fixed',
            'fixed_budget' => 2200,
            'deadline_at' => now()->addDays(10)->toDateString(),
            'tags' => $tags->pluck('id')->all(),
        ]);

        $projectResponse->assertCreated();

        Queue::assertPushed(SendProjectPublishedEmailJob::class, 1);

        $project = Project::query()->latest('id')->firstOrFail();

        $firstFreelancer = User::factory()->freelancer()->create();
        $secondFreelancer = User::factory()->freelancer()->create();
        FreelancerProfile::factory()->create(['user_id' => $firstFreelancer->id]);
        FreelancerProfile::factory()->create(['user_id' => $secondFreelancer->id]);

        $acceptedCandidate = Bid::factory()->for($project)->for($firstFreelancer, 'freelancer')->create();
        $rejectedCandidate = Bid::factory()->for($project)->for($secondFreelancer, 'freelancer')->create();

        $this->patchJson("/api/bids/{$acceptedCandidate->id}/accept")->assertOk();

        Queue::assertPushed(SendBidAcceptedEmailJob::class, fn (SendBidAcceptedEmailJob $job): bool => $job->bidId === $acceptedCandidate->id);
        Queue::assertPushed(SendBidRejectedEmailJob::class, fn (SendBidRejectedEmailJob $job): bool => $job->bidId === $rejectedCandidate->id);
    }

    public function test_creating_a_freelancer_review_dispatches_and_refreshes_cached_rating(): void
    {
        Queue::fake();

        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();
        $project = Project::factory()->closed()->for($client, 'client')->create();

        $freelancer->receivedReviews()->create([
            'project_id' => $project->id,
            'client_id' => $client->id,
            'rating' => 4,
            'comment' => 'Great communication.',
        ]);

        Queue::assertPushed(RecalculateFreelancerRatingJob::class, fn (RecalculateFreelancerRatingJob $job): bool => $job->freelancerId === $freelancer->id);

        $secondProject = Project::factory()->closed()->for($client, 'client')->create();

        $freelancer->receivedReviews()->create([
            'project_id' => $secondProject->id,
            'client_id' => $client->id,
            'rating' => 5,
            'comment' => 'Excellent delivery.',
        ]);

        $job = new RecalculateFreelancerRatingJob($freelancer->id);
        $job->handle(app(MarketplaceCacheService::class));

        $this->assertSame(4.5, User::query()->findOrFail($freelancer->id)->average_rating);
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
