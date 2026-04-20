<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'email' => $this->email,
            'role' => $this->role->value,
            'is_verified' => $this->is_verified,
            'is_active' => $this->is_active,
            'is_founder' => $this->is_founder,
            'member_since' => $this->member_since_human,
            'location' => [
                'city' => $this->city?->name,
                'country' => $this->city?->country?->name,
            ],
            'profile' => $this->freelancerProfile ? [
                'bio' => $this->freelancerProfile->bio,
                'phone' => $this->freelancerProfile->phone,
                'avatar_url' => $this->freelancerProfile->avatar_url,
                'availability_status' => $this->freelancerProfile->availability_status?->value,
                'portfolio_links' => $this->freelancerProfile->portfolio_links ?? [],
                'skills_summary' => $this->freelancerProfile->skills_summary ?? [],
                'hourly_rate' => $this->freelancerProfile->formatted_hourly_rate,
                'skills' => $this->freelancerProfile->relationLoaded('skills')
                    ? $this->freelancerProfile->skills->map(fn ($skill): array => [
                        'id' => $skill->id,
                        'name' => $skill->name,
                        'years_of_experience' => $skill->pivot->years_of_experience,
                    ])->all()
                    : [],
            ] : null,
            'rating' => $this->rating_display,
        ];
    }
}
