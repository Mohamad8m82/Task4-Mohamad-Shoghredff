<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FreelancerDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'avatar_url' => $this->freelancerProfile?->avatar_url,
            'bio' => $this->freelancerProfile?->bio,
            'phone' => $this->freelancerProfile?->phone,
            'availability_status' => $this->freelancerProfile?->availability_status?->value,
            'portfolio_links' => $this->freelancerProfile?->portfolio_links ?? [],
            'skills_summary' => $this->freelancerProfile?->skills_summary ?? [],
            'hourly_rate' => $this->freelancerProfile?->formatted_hourly_rate,
            'rating' => $this->rating_display,
            'member_since' => $this->member_since_human,
            'projects_count' => $this->projects_count ?? 0,
            'location' => [
                'city' => $this->city?->name,
                'country' => $this->city?->country?->name,
            ],
            'skills' => $this->whenLoaded('freelancerProfile', fn (): array => $this->freelancerProfile->skills
                ->map(fn ($skill): array => [
                    'id' => $skill->id,
                    'name' => $skill->name,
                    'years_of_experience' => $skill->pivot->years_of_experience,
                ])
                ->all()),
            'reviews' => ReviewResource::collection($this->whenLoaded('receivedReviews')),
        ];
    }
}
