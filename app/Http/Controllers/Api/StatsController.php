<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StatsResource;
use App\Services\StatsService;

class StatsController extends Controller
{
    public function __construct(
        private readonly StatsService $stats,
    ) {}

    public function index(): StatsResource
    {
        return StatsResource::make($this->stats->overview())->additional([
            'message' => 'Founder statistics retrieved successfully.',
        ]);
    }
}
