<?php

namespace App\Rules;

use App\Services\AiNewsroom\UrlSecurityValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeExternalUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        if (! app(UrlSecurityValidator::class)->isSafeUrl((string) $value)) {
            $fail('The URL is invalid or points to a blocked internal/private network address.');
        }
    }
}
