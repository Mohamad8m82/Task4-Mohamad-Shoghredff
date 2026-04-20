<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SyncFreelancerSkillsRequest;
use App\Http\Requests\UpdateFreelancerProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\FreelancerService;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(
        private readonly FreelancerService $freelancers,
    ) {}

    public function show(Request $request): ProfileResource
    {
        return ProfileResource::make($this->freelancers->current($request->user()))->additional([
            'message' => 'Profile retrieved successfully.',
        ]);
    }

    public function update(UpdateFreelancerProfileRequest $request): ProfileResource
    {
        return ProfileResource::make($this->freelancers->updateProfile($request->user(), $request->validated()))->additional([
            'message' => 'Profile updated successfully.',
        ]);
    }

    public function syncSkills(SyncFreelancerSkillsRequest $request): ProfileResource
    {
        return ProfileResource::make($this->freelancers->syncSkills($request->user(), $request->validated()))->additional([
            'message' => 'Skills updated successfully.',
        ]);
    }
}
