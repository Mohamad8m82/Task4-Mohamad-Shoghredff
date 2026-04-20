<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Rules\NoOffensiveContent;

class StoreBidRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        /** @var Project $project */
        $project = $this->route('project');
        $user = $this->user();

        if (! $user || ! $user->isFreelancer()) {
            return $this->deny('Only freelancers can submit bids.');
        }

        if ($project->client_id === $user->id) {
            return $this->deny('Freelancers cannot bid on their own projects.');
        }

        if ($project->status !== ProjectStatus::OPEN) {
            return $this->deny('Bids are allowed only on open projects.');
        }

        if ($project->bids()->where('freelancer_id', $user->id)->exists()) {
            return $this->deny('You have already submitted a bid for this project.');
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cover_letter' => trim((string) $this->input('cover_letter')),
        ]);
    }

    public function rules(): array
    {
        return [
            'proposed_amount' => ['required', 'numeric', 'min:1'],
            'cover_letter' => ['required', 'string', 'min:40', 'max:3000', new NoOffensiveContent],
            'delivery_days' => ['required', 'integer', 'min:1', 'max:365'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
        ];
    }
}
