<?php

namespace App\Http\Requests;

use App\Enums\AvailabilityStatus;
use Illuminate\Validation\Rule;

class UpdateFreelancerProfileRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->isFreelancer()
            ? true
            : $this->deny('Only freelancers can update a freelancer profile.');
    }

    public function rules(): array
    {
        return [
            'bio' => ['required', 'string', 'min:30', 'max:3000'],
            'hourly_rate' => ['required', 'numeric', 'min:1'],
            'phone' => ['required', 'string', 'min:8', 'max:25'],
            'availability_status' => ['required', Rule::enum(AvailabilityStatus::class)],
            'portfolio_links' => ['nullable', 'array'],
            'portfolio_links.*' => ['url'],
            'avatar' => ['nullable', 'image', 'max:5120'],
        ];
    }
}
