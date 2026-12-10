<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

it('lets guests switch between the three app screenshots and wrap back to the scanner', function (): void {
    visit(route('self-host', absolute: false))
        ->assertAriaAttribute('button[aria-label="Show Snap to Track"]', 'pressed', 'true')
        ->click('button[aria-label="Next screenshot"]')
        ->assertAriaAttribute('button[aria-label="Show Acara Chat"]', 'pressed', 'true')
        ->click('button[aria-label="Show Logbook"]')
        ->assertAriaAttribute('button[aria-label="Show Logbook"]', 'pressed', 'true')
        ->click('button[aria-label="Next screenshot"]')
        ->assertAriaAttribute('button[aria-label="Show Snap to Track"]', 'pressed', 'true')
        ->assertNoJavaScriptErrors();
});

it('lets guests compare hosting options and jump to the cost checklist', function (): void {
    visit(route('self-host', absolute: false))
        ->click('header a[href="#hosting-options"]')
        ->assertFragmentIs('hosting-options')
        ->assertSeeIn('#hosting-options', 'Your own VPS')
        ->click('#hosting-options a[href="#hosting-costs"]')
        ->assertFragmentIs('hosting-costs')
        ->assertSeeIn('#hosting-costs', 'Database, photos and backups')
        ->assertSeeIn('#hosting-costs', 'AI usage')
        ->assertNoJavaScriptErrors();
});
