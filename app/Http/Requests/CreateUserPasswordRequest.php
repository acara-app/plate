<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\PasswordRecoveryEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class CreateUserPasswordRequest extends FormRequest
{
    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255', 'alpha_dash:ascii'],
            'email' => ['bail', 'required', 'string', 'max:255', new PasswordRecoveryEmail],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function getRedirectUrl(): string
    {
        if ($this->validator->errors()->hasAny(['token', 'email'])) {
            return route('password.request');
        }

        return route('password.reset', $this->only('token', 'email'));
    }
}
