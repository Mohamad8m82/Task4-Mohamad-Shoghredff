<?php

namespace App\Notifications;

use App\Contracts\Notifications\ProjectNotifierInterface;
use App\Jobs\SendProjectPublishedEmailJob;
use App\Models\Project;

class QueuedProjectNotifier implements ProjectNotifierInterface
{
    public function projectPublished(Project $project): void
    {
        SendProjectPublishedEmailJob::dispatch($project->getKey());
    }
}
