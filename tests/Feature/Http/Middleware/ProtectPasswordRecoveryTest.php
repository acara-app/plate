<?php

declare(strict_types=1);

it('opens password recovery in a separate document without analytics or referrers', function (string $route, array $parameters): void {
    app()->detectEnvironment(fn (): string => 'production');
    $recoveryUrl = route($route, $parameters);
    $loginUrl = route('login');

    $login = $this->get($loginUrl)->assertSee('cloud.umami.is/script.js');

    $this->get($recoveryUrl, [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $login->inertiaPage()['version'],
    ])->assertConflict()->assertHeader('X-Inertia-Location', $recoveryUrl);

    $recovery = $this->get($recoveryUrl)
        ->assertOk()
        ->assertDontSee('cloud.umami.is')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    $this->get($loginUrl, [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $recovery->inertiaPage()['version'],
    ])->assertConflict()->assertHeader('X-Inertia-Location', $loginUrl);
})->with([
    'request a reset link' => ['password.request', []],
    'open an emailed link' => ['password.reset', ['token' => 'test-token', 'email' => 'user@example.test']],
]);
