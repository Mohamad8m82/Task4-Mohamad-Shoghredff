<?php

namespace App\Jobs;

use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendProjectPublishedEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly int $projectId,
    ) {
        $this->afterCommit();
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $project = Project::query()
            ->with('client')
            ->find($this->projectId);

        if (! $project || ! $project->client) {
            return;
        }

        Mail::raw(
            "Your project \"{$project->title}\" has been published successfully on HireHub.",
            function ($message) use ($project): void {
                $message
                    ->to($project->client->email, $project->client->full_name)
                    ->subject('HireHub Project Published');
            },
        );
    }
}
