<?php

namespace App\Http\Requests;

use App\Enums\ProjectBudgetType;
use App\Rules\NoOffensiveContent;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && $user->isClient()
            ? true
            : $this->deny('Only clients can publish projects.');
    }

    protected function prepareForValidation(): void
    {
        $tags = collect($this->input('tags', []))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->merge([
            'title' => trim((string) $this->input('title')),
            'description' => trim((string) $this->input('description')),
            'budget_type' => strtolower((string) $this->input('budget_type')),
            'tags' => $tags,
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:10', 'max:150', new NoOffensiveContent],
            'description' => ['required', 'string', 'min:50', 'max:5000', new NoOffensiveContent],
            'budget_type' => ['required', Rule::enum(ProjectBudgetType::class)],
            'fixed_budget' => ['nullable', 'required_if:budget_type,fixed', 'prohibited_unless:budget_type,fixed', 'numeric', 'min:1'],
            'hourly_rate' => ['nullable', 'required_if:budget_type,hourly', 'prohibited_unless:budget_type,hourly', 'numeric', 'min:1'],
            'deadline_at' => ['required', 'date', 'after:today'],
            'tags' => ['nullable', 'array', 'max:5'],
            'tags.*' => ['integer', 'distinct', 'exists:tags,id'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:10240'],
        ];
    }
}
