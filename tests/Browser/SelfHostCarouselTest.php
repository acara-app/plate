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

it('applies the Starter credit without reducing the monthly plan fee', function (): void {
    visit(route('self-host', absolute: false))
        ->click('#laravel-cloud a[href="#hosting-costs"]')
        ->keys('#cloud-usage', 'Home')
        ->assertSeeIn('#hosting-costs dd[aria-live]', '$5')
        ->keys('#cloud-usage', 'End')
        ->assertSeeIn('#hosting-costs dd[aria-live]', '$50')
        ->assertNoJavaScriptErrors();
});
