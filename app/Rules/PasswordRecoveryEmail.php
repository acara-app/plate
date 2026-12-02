<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Egulias\EmailValidator\EmailValidator;
use Egulias\EmailValidator\Validation\RFCValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

final readonly class PasswordRecoveryEmail implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (
            ! is_string($value)
            || mb_strlen($value, '8bit') > 255
            || strpbrk($value, "\r\n") !== false
            || ! (new EmailValidator)->isValid($value, new RFCValidation)
        ) {
            $fail('validation.email')->translate();
        }
    }
}
