<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilterProjectsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'min_budget' => $this->filled('min_budget') ? (float) $this->input('min_budget') : null,
            'this_month' => $this->boolean('this_month'),
        ]);
    }

    public function rules(): array
    {
        return [
            'min_budget' => ['nullable', 'numeric', 'min:0'],
            'this_month' => ['nullable', 'boolean'],
        ];
    }
}
