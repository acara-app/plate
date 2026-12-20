<?php

declare(strict_types=1);

use App\Enums\MeasurementSystem;
use App\Enums\WeightUnit;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

it('converts the weight in the sheet and remembers the choice across days and reading details', function (): void {
    Http::preventStrayRequests();
    $this->travelTo(CarbonImmutable::parse('2026-10-21 12:00:00', 'UTC'));
    $user = User::factory()->create(['timezone' => 'UTC', 'locale' => 'en']);
    $profile = UserProfile::factory()->for($user)->create(['weight' => 70, 'measurement_system' => MeasurementSystem::Metric]);
    $this->actingAs($user);
    $logbook = route('health-entries.index', absolute: false);
    $yesterday = now('UTC')->subDay()->toDateString();

    visit($logbook)
        ->on()->mobile()
        ->assertSee('Last known')
        ->click('button[aria-labelledby^="weight-heading"]')
        ->assertValue('#weight', '70')
        ->click('fieldset label:has-text("lb")')
        ->assertValue('#weight', '154.32')
        ->fill('#weight', '160.5')
        ->press('Save')
        ->assertSee('160.5 lb')
        ->assertMissing('#weight')
        ->click('button[aria-labelledby^="weight-heading"]')
        ->assertValue('#weight', '160.5')
        ->fill('#weight', '160')
        ->press('Save changes')
        ->assertMissing('#weight')
        ->assertSee('160 lb')
        ->click('a[href$="date='.$yesterday.'"]')
        ->assertSee('Log weight')
        ->navigate($logbook)
        ->assertSee('160 lb')
        ->click('a:has-text("160 lb")')
        ->assertSee('160 lb')
        ->press('Edit')
        ->assertValue('#weight', '160')
        ->click('fieldset label:has-text("kg")')
        ->assertValue('#weight', '72.57')
        ->press('Save changes')
        ->assertMissing('#weight')
        ->assertSee('72.57 kg')
        ->assertNoJavaScriptErrors();

    expect($profile->refresh())->weight->toBe(72.57)->weight_unit->toBe(WeightUnit::Kg);
    expect($user->healthSyncSamples()->sole()->value)->toBe(72.5748);
});

it('shows the unusual weight for confirmation before saving it', function (): void {
    Http::preventStrayRequests();
    $user = User::factory()->create(['timezone' => 'UTC', 'locale' => 'en']);
    $profile = UserProfile::factory()->for($user)->create(['weight' => 70, 'height' => 180, 'measurement_system' => MeasurementSystem::Metric]);
    $this->actingAs($user);

    visit(route('health-entries.index', absolute: false))->on()->mobile()
        ->click('button[aria-labelledby^="weight-heading"]')
        ->fill('#weight', '160')
        ->press('Save')
        ->assertSee('I confirm that 160 kg')
        ->check('confirm_weight_kg')
        ->press('Save')
        ->assertMissing('#weight')
        ->assertSee('160 kg')
        ->assertNoJavaScriptErrors();

    expect($profile->refresh()->weight)->toBe(160.0);
});
