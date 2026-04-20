<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BidResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'proposed_amount' => (float) $this->proposed_amount,
            'formatted_amount' => '$'.number_format((float) $this->proposed_amount, 2),
            'cover_letter' => $this->cover_letter,
            'delivery_days' => $this->delivery_days,
            'status' => $this->status->value,
            'submitted_at' => $this->created_at?->toDateTimeString(),
            'freelancer' => $this->whenLoaded('freelancer', fn (): array => [
                'id' => $this->freelancer->id,
                'name' => $this->freelancer->full_name,
                'avatar_url' => $this->freelancer->freelancerProfile?->avatar_url,
                'rating' => $this->freelancer->rating_display,
            ]),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'project' => $this->whenLoaded('project', fn (): array => [
                'id' => $this->project->id,
                'title' => $this->project->title,
                'status' => $this->project->status->value,
                'budget' => $this->project->formatted_budget,
            ]),
            'accepted_project_context' => $this->when(
                $this->status->isAccepted()
                && $this->relationLoaded('project')
                && $this->project->relationLoaded('attachments'),
                fn (): array => [
                    'attachments' => AttachmentResource::collection($this->project->attachments)->resolve(),
                    'reviews' => ReviewResource::collection($this->project->reviews)->resolve(),
                ],
            ),
        ];
    }
}
