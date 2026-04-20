<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class NoOffensiveContent implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $content = Str::lower((string) $value);

        foreach (config('moderation.blocked_terms', []) as $term) {
            if (Str::contains($content, Str::lower($term))) {
                $fail("The {$attribute} contains blocked language.");

                return;
            }
        }
    }
}
