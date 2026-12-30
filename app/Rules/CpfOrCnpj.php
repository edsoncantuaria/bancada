<?php

namespace App\Rules;

use App\Domain\Document\Cnpj;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

class CpfOrCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $length = strlen(Cnpj::digits((string) $value));

        if ($length === 14) {
            if (! Cnpj::isValid((string) $value)) {
                $fail(__('The CNPJ is not valid.'));
            }

            return;
        }

        $validator = Validator::make([$attribute => $value], [$attribute => [new Cpf]]);
        if ($validator->fails()) {
            $fail($length === 11 ? __('The CPF is not valid.') : __('Enter a CPF (11 digits) or a CNPJ (14 digits).'));
        }
    }
}
