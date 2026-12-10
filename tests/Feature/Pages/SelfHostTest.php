<?php

declare(strict_types=1);

it('guides guests through choosing an agent and setting up a personal copy before optional hosting', function (): void {
    $this->get('/self-host')
        ->assertOk()
        ->assertSeeTextInOrder([
            'Build Your Personal Health App with Acara Plate',
            'Run your own calorie tracker',
            'Explore hosting options',
            'Can I run my own calorie tracker?',
            'Logbook, your daily diary, works without one.',
            'OpenCode', 'Claude Code', 'Codex',
            'What powers Acara Plate?',
            'What do I need to install?',
            'Check my computer',
            'https://github.com/acara-app/plate',
            'Set up Acara Plate on this computer',
            'Check for upgrade messages',
            'Hide the messages',
            'Your own VPS', 'Hetzner', 'AWS EC2', 'DigitalOcean',
            'Laravel Forge', 'Laravel Cloud', 'Bref',
            'Plan my deployment',
            'php artisan migrate --force',
            'Check privacy and practice a restore',
            'What will hosting cost?',
        ])
        ->assertDontSeeText('STRIPE_SECRET')
        ->assertDontSeeText('Writer Program')
        ->assertDontSeeText('Deploy on Laravel Cloud')
        ->assertDontSee('rel="sponsored"', false);
});
