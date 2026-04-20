<?php

namespace App\Http\Requests;

class SyncFreelancerSkillsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->isFreelancer()
            ? true
            : $this->deny('Only freelancers can update freelancer skills.');
    }

    protected function prepareForValidation(): void
    {
        $skills = collect($this->input('skills', []))
            ->unique('skill_id')
            ->values()
            ->all();

        $this->merge([
            'skills' => $skills,
        ]);
    }

    public function rules(): array
    {
        return [
            'skills' => ['required', 'array', 'min:1'],
            'skills.*.skill_id' => ['required', 'integer', 'distinct', 'exists:skills,id'],
            'skills.*.years_of_experience' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
