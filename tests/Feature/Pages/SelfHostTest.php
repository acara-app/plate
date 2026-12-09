<?php

declare(strict_types=1);

it('guides guests through choosing an agent and setting up a personal copy before optional hosting', function (): void {
    $this->get('/self-host')
        ->assertSeeTextInOrder([
            'Customize and Self-Host Acara Plate with AI Coding Agents and Laravel Cloud',
            'If Laravel accepts this guide',
            'Run your own calorie tracker',
            'OpenCode', 'Claude Code', 'Codex',
            'https://github.com/acara-app/plate',
            'Set up Acara Plate on this computer',
            'Check for upgrade messages',
            'Hide the messages',
            'Connect your GitHub repository',
            'php artisan migrate --force',
            'Check privacy and practice a restore',
            'What will hosting cost?',
        ])
        ->assertDontSeeText('STRIPE_SECRET')
        ->assertSee('https://laravel.com/cloud/docs/quickstart')
        ->assertSee('href="https://laravel.com/cloud/pricing" rel="sponsored"', false);
});
