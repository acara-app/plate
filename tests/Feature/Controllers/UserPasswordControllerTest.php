<?php

declare(strict_types=1);

use App\Http\Controllers\UserPasswordController;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

covers(UserPasswordController::class);

it('renders reset password page', function (): void {
    $response = $this->fromRoute('home')
        ->get(route('password.reset', ['token' => 'fake-token']));

    $response->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('user-password/create')
            ->has('email')
            ->has('token'));
});

it('may reset password', function (string $email): void {
    Event::fake([PasswordReset::class]);

    $user = User::factory()->create([
        'email' => $email,
    ]);

    $token = Password::createToken($user);

    $response = $this->fromRoute('password.reset', ['token' => $token])
        ->post(route('password.store'), [
            'email' => $email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'token' => $token,
        ]);

    $response->assertRedirectToRoute('login')
        ->assertSessionHas('status');

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();

    Event::assertDispatched(PasswordReset::class);
})->with([
    'typical address' => 'test@example.com',
    'legacy 255-byte address' => 'reader@'.implode('.', array_fill(0, 4, str_repeat('a', 60))).'.test',
]);

it('fails with invalid token', function (): void {
    $user = User::factory()->create([
        'email' => 'test@example.com',
    ]);

    $resetUrl = route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]);
    $this->get($resetUrl);
    $this->get(route('login'));

    $response = $this->post(route('password.store'), [
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
        'token' => 'invalid-token',
    ]);

    $response->assertRedirect($resetUrl)
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertSessionHasErrors('email');
});

it('fails with non-existent email', function (): void {
    $response = $this->fromRoute('password.reset', ['token' => 'fake-token'])
        ->post(route('password.store'), [
            'email' => 'nonexistent@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'token' => 'fake-token',
        ]);

    $response->assertRedirectToRoute('password.reset', ['token' => 'fake-token', 'email' => 'nonexistent@example.com'])
        ->assertSessionHasErrors('email');
});

it('requires email', function (): void {
    $response = $this->fromRoute('password.reset', ['token' => 'fake-token'])
        ->post(route('password.store'), [
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'token' => 'fake-token',
        ]);

    $response->assertRedirectToRoute('password.request')
        ->assertSessionHasErrors('email');
});

it('requires password', function (): void {
    $this->get(route('login'));
    $response = $this->post(route('password.store'), [
        'email' => 'test@example.com',
        'token' => 'fake-token',
    ]);

    $response->assertRedirectToRoute('password.reset', ['token' => 'fake-token', 'email' => 'test@example.com'])
        ->assertSessionHasErrors('password');
});

it('requires password confirmation', function (): void {
    $response = $this->fromRoute('password.reset', ['token' => 'fake-token'])
        ->post(route('password.store'), [
            'email' => 'test@example.com',
            'password' => 'new-password',
            'token' => 'fake-token',
        ]);

    $response->assertRedirectToRoute('password.reset', ['token' => 'fake-token', 'email' => 'test@example.com'])
        ->assertSessionHasErrors('password');
});

it('requires matching password confirmation', function (): void {
    $response = $this->fromRoute('password.reset', ['token' => 'fake-token'])
        ->post(route('password.store'), [
            'email' => 'test@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
            'token' => 'fake-token',
        ]);

    $response->assertRedirectToRoute('password.reset', ['token' => 'fake-token', 'email' => 'test@example.com'])
        ->assertSessionHasErrors('password');
});

it('renders edit password page', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->fromRoute('dashboard')
        ->get(route('password.edit'));

    $response->assertOk()
        ->assertInertia(fn ($page) => $page->component('user-password/edit'));
});

it('may update password', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('old-password'),
    ]);

    $response = $this->actingAs($user)
        ->fromRoute('password.edit')
        ->put(route('password.update'), [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertRedirectToRoute('password.edit')
        ->assertCookieMissing(Auth::getRecallerName());

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

it('signs other remembered devices out but keeps this device signed in after a password change', function (): void {
    $user = User::factory()->withoutTwoFactor()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('old-password'),
    ]);

    $signIn = $this->fromRoute('login')
        ->post(route('login.store'), [
            'email' => 'test@example.com',
            'password' => 'old-password',
            'remember' => true,
        ]);

    $passwordChange = $this->withCookie(Auth::getRecallerName(), $signIn->getCookie(Auth::getRecallerName())->getValue())
        ->fromRoute('password.edit')
        ->put(route('password.update'), [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $passwordChange->assertRedirectToRoute('password.edit');

    revisitAfterSessionExpires($signIn)->assertRedirectToRoute('login');
    revisitAfterSessionExpires($passwordChange)->assertOk();

    $this->assertAuthenticatedAs($user);
});

it('requires current password to update', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->fromRoute('password.edit')
        ->put(route('password.update'), [
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertRedirectToRoute('password.edit')
        ->assertSessionHasErrors('current_password');
});

it('requires correct current password to update', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('old-password'),
    ]);

    $response = $this->actingAs($user)
        ->fromRoute('password.edit')
        ->put(route('password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response->assertRedirectToRoute('password.edit')
        ->assertSessionHasErrors('current_password');
});

it('requires new password to update', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('old-password'),
    ]);

    $response = $this->actingAs($user)
        ->fromRoute('password.edit')
        ->put(route('password.update'), [
            'current_password' => 'old-password',
        ]);

    $response->assertRedirectToRoute('password.edit')
        ->assertSessionHasErrors('password');
});

it('redirects authenticated users away from reset password', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->fromRoute('dashboard')
        ->get(route('password.reset', ['token' => 'fake-token']));

    $response->assertRedirectToRoute('dashboard');
});
