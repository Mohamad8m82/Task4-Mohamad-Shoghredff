<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FreelancerListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'avatar_url' => $this->freelancerProfile?->avatar_url,
            'availability_status' => $this->freelancerProfile?->availability_status?->value,
            'hourly_rate' => $this->freelancerProfile?->formatted_hourly_rate,
            'skills_summary' => $this->freelancerProfile?->skills_summary ?? [],
            'rating' => $this->rating_display,
            'member_since' => $this->member_since_human,
            'projects_count' => $this->projects_count ?? 0,
            'location' => [
                'city' => $this->city?->name,
                'country' => $this->city?->country?->name,
            ],
        ];
    }
}
