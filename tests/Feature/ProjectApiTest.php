<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_projects_endpoint_returns_paginated_cards_and_logs_the_request(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->getJson('/api/projects');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'budget_type',
                        'budget',
                        'bids_count',
                        'tags',
                    ],
                ],
                'links',
                'meta',
                'message',
            ]);

        $this->assertDatabaseHas('request_logs', [
            'route_name' => 'projects.index',
            'response_status' => 200,
        ]);
    }

    public function test_client_can_create_a_project_with_tags_and_attachments(): void
    {
        Storage::fake('public');

        $client = User::factory()->client()->create();
        $tags = Tag::factory()->count(2)->create();

        Sanctum::actingAs($client);

        $response = $this->post('/api/projects', [
            'title' => 'Build a Laravel marketplace API',
            'description' => str_repeat('Detailed scope for freelancers. ', 4),
            'budget_type' => 'fixed',
            'fixed_budget' => 1500,
            'deadline_at' => now()->addDays(10)->toDateString(),
            'tags' => $tags->pluck('id')->all(),
            'attachments' => [
                UploadedFile::fake()->create('brief.pdf', 100, 'application/pdf'),
            ],
        ], [
            'Accept' => 'application/json',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.title', 'Build a Laravel marketplace API')
            ->assertJsonPath('data.tags.0', $tags->first()->name);

        $project = Project::query()->latest('id')->first();

        $this->assertNotNull($project);
        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'client_id' => $client->id,
            'title' => 'Build a Laravel marketplace API',
        ]);
        $this->assertCount(2, $project->tags);
        $this->assertCount(1, $project->attachments);
    }
}
