<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\PasswordRecoveryEmail;
use Illuminate\Foundation\Http\Attributes\RedirectToRoute;
use Illuminate\Foundation\Http\FormRequest;

/** @codeCoverageIgnore */
#[RedirectToRoute('password.request')]
final class CreateUserEmailResetNotificationRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string|PasswordRecoveryEmail>>
     */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'max:255', new PasswordRecoveryEmail],
        ];
    }
}
