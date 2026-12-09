<?php

declare(strict_types=1);

it('guides guests through choosing an agent and setting up a personal copy before optional hosting', function (): void {
    $this->get('/self-host')
        ->assertSeeTextInOrder([
            'Customize and Self-Host Acara Plate with Coding Agents',
            'OpenCode', 'Claude Code', 'Codex',
            'https://github.com/acara-app/plate',
            'Set up Acara Plate on this computer',
            'Check for upgrade messages',
            'Hide the messages',
            'php artisan migrate --force',
        ])
        ->assertDontSeeText('STRIPE_SECRET')
        ->assertSee('https://laravel.com/cloud/docs/quickstart');
});
