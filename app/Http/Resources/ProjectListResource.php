<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'budget_type' => $this->budget_type->value,
            'budget' => $this->formatted_budget,
            'days_remaining' => $this->days_remaining,
            'status' => $this->status->value,
            'client' => $this->whenLoaded('client', fn (): array => [
                'id' => $this->client->id,
                'name' => $this->client->full_name,
            ]),
            'bids_count' => $this->bids_count ?? 0,
            'average_rating' => $this->reviews_avg_rating === null ? null : round((float) $this->reviews_avg_rating, 1),
            'tags' => $this->whenLoaded('tags', fn (): array => $this->tags->pluck('name')->all()),
            'published_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
