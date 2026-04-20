<?php

namespace App\Http\Requests;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

abstract class ApiFormRequest extends FormRequest
{
    protected string $authorizationMessage = 'This action is unauthorized.';

    protected function deny(string $message): bool
    {
        $this->authorizationMessage = $message;

        return false;
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException($this->authorizationMessage);
    }
}
