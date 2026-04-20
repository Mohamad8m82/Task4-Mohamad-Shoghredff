<?php

namespace App\Contracts\Repositories;

use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ProjectRepositoryInterface
{
    public function paginateOpen(array $filters, int $perPage = 15): LengthAwarePaginator;

    public function findDetails(Project|int $project): Project;
}
