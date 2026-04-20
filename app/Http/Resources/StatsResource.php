<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total_users' => $this->resource['total_users'],
            'total_projects' => $this->resource['total_projects'],
            'total_bids' => $this->resource['total_bids'],
            'total_bid_value' => $this->resource['total_bid_value'],
        ];
    }
}
