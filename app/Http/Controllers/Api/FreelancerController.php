<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterFreelancersRequest;
use App\Http\Resources\FreelancerDetailResource;
use App\Http\Resources\FreelancerListResource;
use App\Models\User;
use App\Services\FreelancerService;

class FreelancerController extends Controller
{
    public function __construct(
        private readonly FreelancerService $freelancers,
    ) {}

    public function index(FilterFreelancersRequest $request)
    {
        return FreelancerListResource::collection(
            $this->freelancers->paginateDirectory($request->validated()),
        )->additional([
            'message' => 'Freelancers retrieved successfully.',
        ]);
    }

    public function show(User $freelancer): FreelancerDetailResource
    {
        return FreelancerDetailResource::make($this->freelancers->findDetails($freelancer))->additional([
            'message' => 'Freelancer details retrieved successfully.',
        ]);
    }
}
