<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\ProjectRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\FilterProjectsRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Resources\ProjectDetailResource;
use App\Http\Resources\ProjectListResource;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectRepositoryInterface $projects,
        private readonly ProjectService $projectService,
    ) {}

    public function index(FilterProjectsRequest $request)
    {
        $projects = $this->projects->paginateOpen($request->validated());

        return ProjectListResource::collection($projects)->additional([
            'message' => 'Open projects retrieved successfully.',
        ]);
    }

    public function show(Project $project): ProjectDetailResource
    {
        return ProjectDetailResource::make($this->projects->findDetails($project))->additional([
            'message' => 'Project details retrieved successfully.',
        ]);
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = $this->projectService->create($request->user(), $request->validated());

        return ProjectDetailResource::make($project)
            ->additional(['message' => 'Project created successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
