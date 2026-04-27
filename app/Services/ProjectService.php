<?php

namespace App\Services;

use App\Contracts\Notifications\ProjectNotifierInterface;
use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly ProjectRepositoryInterface $projects,
        private readonly ProjectNotifierInterface $notifier,
        private readonly MarketplaceCacheService $cache,
    ) {}

    public function create(User $client, array $payload): Project
    {
        $project = DB::transaction(function () use ($client, $payload): Project {
            $project = $client->projects()->create([
                'title' => $payload['title'],
                'description' => $payload['description'],
                'budget_type' => $payload['budget_type'],
                'fixed_budget' => $payload['fixed_budget'] ?? null,
                'hourly_rate' => $payload['hourly_rate'] ?? null,
                'deadline_at' => $payload['deadline_at'],
            ]);

            $project->tags()->sync($payload['tags'] ?? []);
            $this->attachments->storeUploadedFiles($project, $payload['attachments'] ?? []);

            return $project;
        });

        $this->cache->invalidateOpenProjects();
        $this->notifier->projectPublished($project);

        return $this->projects->findDetails($project);
    }
}
