<?php

declare(strict_types=1);

use App\Http\Controllers\UserEmailResetNotification;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

covers(UserEmailResetNotification::class);

it('renders forgot password page', function (): void {
    $response = $this->fromRoute('home')
        ->get(route('password.request'));

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('user-email-reset-notification/create')
            ->has('status'));
});

it('may send password reset notification', function (string $email): void {
    Notification::fake();

    $user = User::factory()->create([
        'email' => $email,
    ]);

    $this->get(route('password.request'));
    $this->get(route('login'));

    $response = $this->post(route('password.email'), [
        'email' => $email,
    ]);

    $response->assertRedirectToRoute('password.request')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertSessionHas('status', 'A reset link will be sent if the account exists.');

    Notification::assertSentTo($user, ResetPassword::class);
})->with([
    'typical address' => 'test@example.com',
    '255-character address' => 'reader@'.implode('.', array_fill(0, 4, str_repeat('a', 60))).'.test',
]);

it('returns generic message for non-existent email', function (): void {
    Notification::fake();

    $response = $this->fromRoute('password.request')
        ->post(route('password.email'), [
            'email' => 'nonexistent@example.com',
        ]);

    $response->assertRedirectToRoute('password.request')
        ->assertSessionHas('status', 'A reset link will be sent if the account exists.');

    Notification::assertNothingSent();
});

it('requires email', function (): void {
    $this->get(route('login'));
    $response = $this->post(route('password.email'), []);

    $response->assertRedirectToRoute('password.request')
        ->assertSessionHasErrors('email');
});

it('requires valid email format', function (): void {
    $response = $this->fromRoute('password.request')
        ->post(route('password.email'), [
            'email' => 'not-an-email',
        ]);

    $response->assertRedirectToRoute('password.request')
        ->assertSessionHasErrors('email');
});

it('rejects an oversized email before requesting a reset link', function (): void {
    Password::shouldReceive('sendResetLink')->never();
    $domain = implode('.', array_fill(0, 4, str_repeat('a', 60)));
    $email = "reader1@{$domain}.test";

    $this->post(route('password.email'), ['email' => $email])
        ->assertRedirectToRoute('password.request')
        ->assertSessionHasErrors(['email' => __('validation.max.string', ['attribute' => 'email', 'max' => 255])]);
});

it('redirects authenticated users away from forgot password', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->fromRoute('dashboard')
        ->get(route('password.request'));

    $response->assertRedirectToRoute('dashboard');
});
