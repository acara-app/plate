<?php

declare(strict_types=1);

use App\Enums\GoalChoice;
use App\Enums\MeasurementSystem;
use App\Enums\Sex;
use App\Enums\WeightUnit;
use App\Jobs\AggregateUserDayJob;
use App\Models\HealthSyncSample;
use App\Models\User;
use App\Models\UserProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-10-18 17:00:00', 'UTC'));
});

it('requires authentication to log weight', function (): void {
    $this->post(route('health-entries.weight.store'))->assertRedirectToRoute('login');
});

it('shows the last known weight in the preferred unit before logging today', function (?string $system, ?string $chosen, string $expected): void {
    $user = User::factory()->create();
    UserProfile::factory()->for($user)->create(['weight' => 70.5, 'measurement_system' => $system, 'weight_unit' => $chosen]);

    $this->actingAs($user)->get(route('health-entries.index'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('weightUnit', $expected)
        ->where('dailyWeight.kg', 70.5)
        ->where('dailyWeight.logged', false));
})->with([
    'no onboarding units' => [null, null, 'lb'],
    'imperial' => ['imperial', null, 'lb'],
    'metric' => ['metric', null, 'kg'],
    'remembered choice' => ['metric', 'lb', 'lb'],
]);

it('converts pounds and updates today’s reading and nutrition goals on the local day', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Ulaanbaatar']);
    $profile = UserProfile::factory()->for($user)->create([
        'age' => 30, 'height' => 180, 'weight' => 70, 'sex' => Sex::Male, 'goal_choice' => GoalChoice::HealthyEating,
        'derived_activity_multiplier' => 1.5, 'measurement_system' => MeasurementSystem::Metric,
    ]);
    Queue::fake([AggregateUserDayJob::class]);
    $logbook = route('health-entries.index');
    $route = route('health-entries.weight.store');

    $this->actingAs($user)->from($logbook)->post($route, ['date' => '2026-10-19', 'weight' => 180, 'weight_unit' => 'lb'])
        ->assertRedirect($logbook)->assertSessionHasNoErrors();

    $sample = $user->healthSyncSamples()->sole();
    expect($sample->value)->toBe(81.6466);
    expect($sample->unit)->toBe('kg');
    expect($profile->refresh())->weight->toBe(81.65)->weight_unit->toBe(WeightUnit::Lb)->measurement_system->toBe(MeasurementSystem::Metric);
    Queue::assertPushed(AggregateUserDayJob::class, fn (AggregateUserDayJob $job): bool => $job->uniqueId() === $user->id.':2026-10-18');

    $this->post($route, ['date' => '2026-10-19', 'weight' => 80, 'weight_unit' => 'kg'])->assertSessionHasNoErrors();
    expect($user->healthSyncSamples()->sole()->id)->toBe($sample->id);
    expect($sample->refresh()->value)->toBe(80.0);
    $this->get($logbook)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('weightUnit', 'kg')->where('dailyWeight.logged', true)->where('goals.calories', 2370)
        ->where('loggedDates', ['2026-10-19']));
});

it('adds a manual reading alongside synced weight without changing the profile for past dates', function (): void {
    $user = User::factory()->create(['timezone' => 'UTC']);
    $profile = UserProfile::factory()->for($user)->create(['weight' => 72]);
    $synced = HealthSyncSample::factory()->weight()->fromMobileSync()->for($user)->create(['measured_at' => '2026-10-17 21:00:00', 'value' => 75]);
    $url = route('health-entries.index', ['date' => '2026-10-17']);
    $this->actingAs($user)->get($url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('dailyWeight.synced', true));
    $this->post(route('health-entries.weight.store'), ['date' => '2026-10-17', 'weight' => 74.5, 'weight_unit' => 'kg'])->assertSessionHasNoErrors();

    expect($profile->refresh())->weight->toBe(72.0)->weight_unit->toBe(WeightUnit::Kg);
    expect($synced->refresh()->value)->toBe(75.0);
    $this->get($url)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('dailyWeight.synced', false)->where('dailyWeight.kg', 74.5)->has('entries', 2));
});

it('edits only the latest manual weight and retains grouped vitals and notes', function (): void {
    $user = User::factory()->create(['timezone' => 'UTC']);
    $earlier = HealthSyncSample::factory()->weight()->fromWeb()->for($user)->create(['measured_at' => '2026-10-18 09:00:00', 'value' => 70]);
    $other = HealthSyncSample::factory()->weight()->fromWeb()->create(['measured_at' => '2026-10-18 14:00:00', 'value' => 90]);
    $vitals = ['log_type' => 'vitals', 'measured_at' => '2026-10-18T12:00:00Z', 'weight_unit' => 'lb', 'weight' => 160, 'a1c_value' => 6.5, 'notes' => 'After lunch'];
    $this->actingAs($user)->post(route('health-entries.store'), $vitals)->assertSessionHasNoErrors();
    expect($user->profile()->sole())->weight->toBe(72.57)->weight_unit->toBe(WeightUnit::Lb);
    $weight = $user->healthSyncSamples()->whereNotNull('group_id')->where('type_identifier', 'weight')->sole();

    $this->post(route('health-entries.weight.store'), ['date' => '2026-10-18', 'weight' => 68, 'weight_unit' => 'kg'])->assertSessionHasNoErrors();
    expect($weight->refresh()->value)->toBe(68.0);
    expect($weight->notes)->toBe('After lunch');
    expect($weight->measured_at->toDateTimeString())->toBe('2026-10-18 12:00:00');
    expect($weight->groupMembers()->pluck('value')->sort()->values()->all())->toBe([6.5, 68.0]);
    expect($earlier->refresh()->value)->toBe(70.0);
    expect($other->refresh()->value)->toBe(90.0);

    $this->put(route('health-entries.update', $weight), [...$vitals, 'weight' => 150])->assertSessionHasNoErrors();
    expect($user->profile()->sole())->weight->toBe(68.04)->weight_unit->toBe(WeightUnit::Lb);
});

it('rejects invalid weigh-ins without writing data', function (array $changes, string $field): void {
    $user = User::factory()->create(['timezone' => 'UTC']);
    $this->actingAs($user)->postJson(route('health-entries.weight.store'), [
        'date' => '2026-10-18', 'weight' => 70, 'weight_unit' => 'kg', ...$changes,
    ])->assertUnprocessable()->assertJsonValidationErrors($field);
    expect($user->healthSyncSamples()->exists())->toBeFalse();
})->with([
    'future day' => [['date' => '2026-10-19'], 'date'],
    'missing unit' => [['weight_unit' => null], 'weight_unit'],
    'invalid unit' => [['weight_unit' => 'stone'], 'weight_unit'],
    'empty weight' => [['weight' => null], 'weight'],
    'too light in pounds' => [['weight' => 40, 'weight_unit' => 'lb'], 'weight'],
    'too heavy' => [['weight' => 501], 'weight'],
]);

it('rejects a Vitals weight dated tomorrow in the account timezone', function (): void {
    $user = User::factory()->create(['timezone' => 'Asia/Ulaanbaatar']);
    $this->actingAs($user)->postJson(route('health-entries.store'), [
        'log_type' => 'vitals', 'weight' => 70, 'weight_unit' => 'kg', 'measured_at' => '2026-10-19T16:00:00Z',
    ])->assertUnprocessable()->assertJsonValidationErrors('measured_at');
    expect($user->healthSyncSamples()->exists())->toBeFalse();
});

it('requires confirmation of the exact unusual weight before changing goals', function (string $route, array $fields): void {
    $user = User::factory()->create(['timezone' => 'UTC']);
    $profile = UserProfile::factory()->for($user)->create(['height' => 180, 'weight' => 70]);
    $payload = [...$fields, 'weight' => 160, 'weight_unit' => 'kg'];

    $this->actingAs($user)->postJson(route($route), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors(['confirm_weight_kg' => '160']);
    $this->postJson(route($route), [...$payload, 'weight' => 165, 'confirm_weight_kg' => '160'])
        ->assertUnprocessable()->assertJsonValidationErrors('confirm_weight_kg');
    expect($user->healthSyncSamples()->exists())->toBeFalse();
    expect($profile->refresh()->weight)->toBe(70.0);

    $this->post(route($route), [...$payload, 'confirm_weight_kg' => '160'])->assertSessionHasNoErrors();
    expect($profile->refresh()->weight)->toBe(160.0);
    expect($user->healthSyncSamples()->sole()->value)->toBe(160.0);
})->with([
    'daily card' => ['health-entries.weight.store', ['date' => '2026-10-18']],
    'vitals' => ['health-entries.store', ['log_type' => 'vitals', 'measured_at' => '2026-10-18T09:00:00Z']],
]);

it('uses the remaining latest manual reading after a Vitals correction', function (array $correction): void {
    $user = User::factory()->create(['timezone' => 'UTC']);
    $profile = UserProfile::factory()->for($user)->create(['height' => 180, 'weight' => 75]);
    HealthSyncSample::factory()->weight()->fromWeb()->for($user)->create(['measured_at' => '2026-10-18 08:00:00', 'value' => 70]);
    $vitals = ['log_type' => 'vitals', 'weight' => 75, 'weight_unit' => 'kg', 'a1c_value' => 6.5, 'measured_at' => '2026-10-18T09:00:00Z'];
    $this->actingAs($user)->post(route('health-entries.store'), $vitals)->assertSessionHasNoErrors();
    $sample = $user->healthSyncSamples()->whereNotNull('group_id')->where('type_identifier', 'weight')->sole();
    $this->put(route('health-entries.update', $sample), [...$vitals, ...$correction])->assertSessionHasNoErrors();

    expect($profile->refresh()->weight)->toBe(70.0);
    $this->get(route('health-entries.index'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('dailyWeight.kg', 70));
})->with([
    'earlier today' => [['measured_at' => '2026-10-18T07:00:00Z']],
    'yesterday' => [['measured_at' => '2026-10-17T09:00:00Z']],
    'weight removed from grouped vitals' => [['weight' => null]],
]);
