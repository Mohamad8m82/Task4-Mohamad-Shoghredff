<?php

namespace App\Contracts\Notifications;

use App\Models\Project;

interface ProjectNotifierInterface
{
    public function projectPublished(Project $project): void;
}
