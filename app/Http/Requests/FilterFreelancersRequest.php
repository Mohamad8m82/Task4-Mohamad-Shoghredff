<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterFreelancersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'available_now' => $this->boolean('available_now'),
        ]);
    }

    public function rules(): array
    {
        return [
            'available_now' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['top_rated'])],
        ];
    }
}
