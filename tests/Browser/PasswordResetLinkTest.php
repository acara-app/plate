<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

it('explains how to get a new link when the password reset link is malformed', function (): void {
    visit(route('password.reset', ['token' => 'copied.token', 'email' => 'reader@example.com'], absolute: false))
        ->fill('password', 'new-password')
        ->fill('password_confirmation', 'new-password')
        ->click('@reset-password-button')
        ->assertPathIs(route('password.request', absolute: false))
        ->assertSee('This password reset link is invalid. Enter your email to request a new link.')
        ->assertPresent('@email-password-reset-link-button');
});
