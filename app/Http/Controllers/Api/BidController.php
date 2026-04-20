<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\BidRepositoryInterface;
use App\Contracts\Services\BidServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBidRequest;
use App\Http\Resources\BidResource;
use App\Models\Bid;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class BidController extends Controller
{
    public function __construct(
        private readonly BidRepositoryInterface $bids,
        private readonly BidServiceInterface $bidService,
    ) {}

    public function store(StoreBidRequest $request, Project $project): JsonResponse
    {
        $bid = $this->bidService->create($project, $request->user(), $request->validated());

        return BidResource::make($bid)
            ->additional(['message' => 'Bid submitted successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Bid $bid): BidResource
    {
        $bid = $this->bids->findDetails($bid);

        if ($bid->status->isAccepted()) {
            // Only accepted bids need the heavier post-award project context.
            $bid->loadMissing([
                'project.attachments',
                'project.reviews.client',
            ]);
        }

        return BidResource::make($bid)->additional([
            'message' => 'Bid details retrieved successfully.',
        ]);
    }

    public function accept(Bid $bid): BidResource
    {
        return BidResource::make($this->bidService->accept($bid))->additional([
            'message' => 'Bid accepted successfully.',
        ]);
    }

    public function reject(Bid $bid): BidResource
    {
        return BidResource::make($this->bidService->reject($bid))->additional([
            'message' => 'Bid rejected successfully.',
        ]);
    }
}
