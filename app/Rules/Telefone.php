<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Telefone brasileiro: DDD + número (10 ou 11 dígitos). */
class Telefone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $digitos = strlen((string) preg_replace('/\D/', '', (string) $value));

        if ($digitos < 10 || $digitos > 11) {
            $fail(__('Enter a phone number with area code, such as (11) 91234-5678.'));
        }
    }
}
