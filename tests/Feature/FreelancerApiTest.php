<?php

namespace Tests\Feature;

use App\Models\Bid;
use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreelancerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_freelancer_details_returns_awarded_projects_count(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();

        FreelancerProfile::factory()->create(['user_id' => $freelancer->id]);

        $firstProject = Project::factory()->inProgress()->for($client, 'client')->create();
        $secondProject = Project::factory()->closed()->for($client, 'client')->create();
        $thirdProject = Project::factory()->open()->for($client, 'client')->create();

        Bid::factory()->accepted()->for($firstProject)->for($freelancer, 'freelancer')->create();
        Bid::factory()->accepted()->for($secondProject)->for($freelancer, 'freelancer')->create();
        Bid::factory()->for($thirdProject)->for($freelancer, 'freelancer')->create();

        $this->getJson("/api/freelancers/{$freelancer->id}")
            ->assertOk()
            ->assertJsonPath('data.projects_count', 2);
    }
}
