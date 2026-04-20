<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Bid;
use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BidWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_freelancer_can_submit_a_bid(): void
    {
        Storage::fake('public');

        $client = User::factory()->client()->create();
        $project = Project::factory()->open()->for($client, 'client')->create();
        $freelancer = User::factory()->freelancer()->create();
        FreelancerProfile::factory()->create(['user_id' => $freelancer->id]);

        Sanctum::actingAs($freelancer);

        $response = $this->post("/api/projects/{$project->id}/bids", [
            'proposed_amount' => 900,
            'cover_letter' => str_repeat('I can deliver this project with clear milestones. ', 2),
            'delivery_days' => 14,
            'attachments' => [
                UploadedFile::fake()->create('portfolio.pdf', 80, 'application/pdf'),
            ],
        ], [
            'Accept' => 'application/json',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('bids', [
            'project_id' => $project->id,
            'freelancer_id' => $freelancer->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('attachments', 1);
    }

    public function test_unverified_freelancer_is_blocked_from_submitting_bids(): void
    {
        $client = User::factory()->client()->create();
        $project = Project::factory()->open()->for($client, 'client')->create();
        $freelancer = User::factory()->freelancer(false)->create();
        FreelancerProfile::factory()->create(['user_id' => $freelancer->id]);

        Sanctum::actingAs($freelancer);

        $response = $this->postJson("/api/projects/{$project->id}/bids", [
            'proposed_amount' => 900,
            'cover_letter' => str_repeat('I can deliver this project with clear milestones. ', 2),
            'delivery_days' => 14,
        ]);

        $response
            ->assertForbidden()
            ->assertJsonPath('message', 'Only verified freelancers can perform this action.');
    }

    public function test_accepting_a_bid_rejects_the_rest_and_moves_the_project_to_in_progress(): void
    {
        $client = User::factory()->client()->create();
        $project = Project::factory()->open()->for($client, 'client')->create();

        $firstFreelancer = User::factory()->freelancer()->create();
        $secondFreelancer = User::factory()->freelancer()->create();
        FreelancerProfile::factory()->create(['user_id' => $firstFreelancer->id]);
        FreelancerProfile::factory()->create(['user_id' => $secondFreelancer->id]);

        $acceptedCandidate = Bid::factory()->for($project)->for($firstFreelancer, 'freelancer')->create();
        $otherBid = Bid::factory()->for($project)->for($secondFreelancer, 'freelancer')->create();

        Sanctum::actingAs($client);

        $response = $this->patchJson("/api/bids/{$acceptedCandidate->id}/accept");

        $response
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        $this->assertDatabaseHas('bids', [
            'id' => $acceptedCandidate->id,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('bids', [
            'id' => $otherBid->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'status' => ProjectStatus::IN_PROGRESS->value,
        ]);
    }
}
