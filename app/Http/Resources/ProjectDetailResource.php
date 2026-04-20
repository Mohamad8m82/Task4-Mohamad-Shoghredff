<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'budget_type' => $this->budget_type->value,
            'fixed_budget' => $this->fixed_budget === null ? null : (float) $this->fixed_budget,
            'hourly_rate' => $this->hourly_rate === null ? null : (float) $this->hourly_rate,
            'budget' => $this->formatted_budget,
            'deadline_at' => $this->deadline_at?->toDateString(),
            'days_remaining' => $this->days_remaining,
            'status' => $this->status->value,
            'client' => $this->whenLoaded('client', fn (): array => [
                'id' => $this->client->id,
                'name' => $this->client->full_name,
                'location' => [
                    'city' => $this->client->city?->name,
                    'country' => $this->client->city?->country?->name,
                ],
            ]),
            'bids_count' => $this->bids_count ?? 0,
            'average_rating' => $this->reviews_avg_rating === null ? null : round((float) $this->reviews_avg_rating, 1),
            'tags' => $this->whenLoaded('tags', fn (): array => $this->tags->pluck('name')->all()),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'bids' => BidResource::collection($this->whenLoaded('bids')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'published_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
