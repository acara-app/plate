<?php

declare(strict_types=1);

use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Data\Billing\PhotoEntitlement;
use App\Data\Billing\PhotoOffer;
use App\Enums\SnapFunnelStage;
use App\Models\AnalysisDraft;
use App\Models\HealthSyncSample;
use App\Models\PlanPurchase;
use App\Models\SnapAnalyticsEvent;
use App\Models\User;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Helpers\FakeGuestCheckout;

use function Pest\Laravel\mock;

function guestResultDraft(array $attributes = []): string
{
    $token = Str::random(64);

    AnalysisDraft::factory()->create([
        'token_hash' => AnalysisDraft::hashToken($token),
        ...$attributes,
    ]);

    session()->put('snap_to_track.result', ['draft' => $token, 'request_id' => 'analysis-request-1']);

    return $token;
}

function stubResultPhotoAllowance(int $used, ?PhotoOffer $offer = new PhotoOffer(productId: 7, name: 'Starter', formattedPrice: 'US$2.99')): void
{
    $allowance = mock(ManagesPhotoAnalyses::class);
    $allowance->shouldReceive('enabled')->andReturn(true);
    $allowance->shouldReceive('entitlement')->andReturn(new PhotoEntitlement(enabled: true, limit: 2, used: $used, mode: 'trial', canUpgrade: true, offer: $offer));
}

it('shows the daily overview first, then the meal estimate with its Save action', function (): void {
    guestResultDraft();

    $this->withoutVite()
        ->get(route('snap-to-track.result'))
        ->assertOk()
        ->assertSeeInOrder([
            'Daily calories',
            'a general reference, not goals calculated for you',
            'Grilled chicken breast, Steamed rice',
            '490 kcal',
            'Save this meal',
            'never dose insulin',
        ]);

    expect(AnalysisDraft::query()->sole()->user_id)->toBeNull();
});

it('explains why a meal preview is no longer available', function (array $attributes, string $explanation): void {
    guestResultDraft($attributes);

    Livewire::test('pages::snap-to-track-result')
        ->assertSee($explanation)
        ->call('save', 'register')
        ->assertNoRedirect();
})->with([
    'expired' => [['expires_at' => now()->subMinute()], 'Meal previews expire 24 hours after analysis'],
    'already saved' => [['consumed_at' => now()], 'This meal has already been saved to a food log.'],
]);

it('sends the visitor back to the tool when there is no meal to show', function (Closure $prepare): void {
    $prepare();

    Livewire::test('pages::snap-to-track-result')
        ->assertRedirect(route('snap-to-track'));

    expect(session('snap_to_track.result'))->toBeNull();
})->with([
    'no analysis in this session' => [fn (): null => null],
    'empty restored meal' => [fn (): string => guestResultDraft(['payload' => ['items' => []]])],
    'unknown meal' => [fn () => session()->put('snap_to_track.result', ['draft' => 'missing-token', 'request_id' => null])],
    'meal claimed by another account' => [fn (): string => guestResultDraft(['user_id' => User::factory(), 'claimed_at' => now()])],
]);

it('lets a signed-in member save the meal only when they choose to', function (): void {
    $token = guestResultDraft();

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::snap-to-track-result')
        ->assertNoRedirect()
        ->call('save', 'register')
        ->assertRedirect(route('snap-to-track.save', ['draft' => $token]));

    expect(HealthSyncSample::query()->count())->toBe(0);
});

it('saves the meal once the visitor signs up or logs in', function (string $intent): void {
    $checkout = FakeGuestCheckout::install();
    stubResultPhotoAllowance(used: 1);
    $token = guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->call('save', $intent)
        ->assertRedirect(route($intent));

    expect(session('url.intended'))->toBe(route('snap-to-track.save', ['draft' => $token], absolute: false))
        ->and(session('snap_to_track.auth_path'))->toBe($intent)
        ->and(session('snap_to_track.intent'))->toBe('save')
        ->and(Cookie::queued(AnalysisDraft::PENDING_SAVE_COOKIE)?->getValue())->toBe($token)
        ->and(AnalysisDraft::query()->count())->toBe(1)
        ->and($checkout->sessions)->toBeEmpty();
})->with(['register', 'login']);

it('saves the meal shown on the page even after another analysis replaces it', function (): void {
    $shownToken = guestResultDraft();

    $component = Livewire::test('pages::snap-to-track-result');

    guestResultDraft();

    $component->call('save', 'register')
        ->assertRedirect(route('register'));

    expect(session('url.intended'))->toBe(route('snap-to-track.save', ['draft' => $shownToken], absolute: false));
});

it('shows an unknown fiber estimate as missing rather than zero', function (): void {
    guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->assertSeeInOrder(['Fiber', '—', '/ 28 g', 'Your meal']);
});

it('keeps the second scan free and counts the pack sheet and card once each', function (): void {
    sellPhotoPlans();
    stubResultPhotoAllowance(used: 1);
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());
    guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->assertSeeInOrder([
            'Grilled chicken breast, Steamed rice', '490 kcal', 'Protein', '39 g', 'Carbs', '45 g', 'Fat', '12.5 g',
            'Keep tracking your meals', '15 more meal scans for US$1.99', 'Get 15 scans for $1.99',
            'Scan another meal', '1 free scan left', 'View other pricing options',
            'Save this meal', 'Saving is free', 'See ingredients and portions', 'Already have an account? Log in',
            'Daily calories', 'a general reference', 'Macronutrients', 'Ingredients and portions', '1 cup (160g)',
            '15 more meal scans', '1 free scan remaining', 'Use my remaining free scan',
            'Get 15 scans for $1.99', 'View other pricing options', 'Save my meal for free',
        ])
        ->assertDontSee('Starter')
        ->assertDontSee('Both free scans used')
        ->call('offerViewed', 'result')
        ->call('offerViewed', 'result')
        ->call('offerViewed', 'result_bar')
        ->call('offerViewed', 'result_bar');

    $placements = SnapAnalyticsEvent::query()->where('name', SnapFunnelStage::OfferViewed->value)->get()->map(fn (SnapAnalyticsEvent $event): mixed => $event->properties['placement']);
    expect($placements->sort()->values()->all())->toBe(['result', 'result_bar']);
    $this->assertDatabaseMissing('snap_analytics_events', ['name' => SnapFunnelStage::UpgradeClicked->value]);
});

it('keeps the first scan free to save when Starter is unavailable', function (?PhotoOffer $offer): void {
    $checkout = FakeGuestCheckout::install();
    sellPhotoPlans();
    stubResultPhotoAllowance(used: 1, offer: $offer);
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());
    guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->assertSee('Save my meal for free')
        ->assertSee('Get 15 scans for $1.99')
        ->assertDontSee('Snap Pro')
        ->call('save', 'register')
        ->assertRedirect(route('register'));

    expect($checkout->sessions)->toBeEmpty();
    $this->assertDatabaseMissing('snap_analytics_events', ['name' => SnapFunnelStage::OfferViewed->value]);
})->with([
    'no offer for this visitor' => [null],
    'only Snap Pro offered' => [new PhotoOffer(productId: 8, name: 'Snap Pro', formattedPrice: 'US$9.00')],
]);

it('offers only the scan pack on both exhausted results and keeps saving free', function (): void {
    stubResultPhotoAllowance(used: 2);
    guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->assertSeeInOrder([
            '15 more meal scans for US$1.99', 'Get 15 scans for $1.99', 'Both free scans used', 'View other pricing options',
            'Save this meal', '15 more meal scans', 'Get 15 scans for $1.99', 'View other pricing options',
        ])
        ->assertSeeHtml('href="'.route('pricing').'"')
        ->assertDontSee('Starter')
        ->assertDontSee('/month')
        ->assertDontSee('Scan another meal')
        ->assertDontSee('1 free scan left')
        ->assertDontSee('Use my remaining free scan')
        ->assertDontSeeHtml('href="'.route('snap-to-track').'"')
        ->call('save', 'register')
        ->assertRedirect(route('register'));
});

it('opens Stripe for the appropriate offer after each free scan', function (int $used, string $placement): void {
    $checkout = FakeGuestCheckout::install();
    $starter = sellPhotoPlans();
    stubResultPhotoAllowance(used: $used, offer: new PhotoOffer(productId: $starter->id, name: $starter->name, formattedPrice: $starter->formatted_price));
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());
    guestResultDraft();

    $result = Livewire::test('pages::snap-to-track-result')->assertNoRedirect();
    expect($checkout->sessions)->toBeEmpty();

    $result->call('offerViewed', $placement)
        ->call('upgrade', $placement)
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');

    foreach ([SnapFunnelStage::OfferViewed, SnapFunnelStage::UpgradeClicked, SnapFunnelStage::CheckoutStarted] as $stage) {
        $event = SnapAnalyticsEvent::query()->where('name', $stage->value)->sole();
        expect($event->properties)->toMatchArray(['placement' => $placement, 'free_scans_used' => $used, 'plan' => '15-scans']);
    }

    expect($checkout->sessions[0]['price'])->toBe('price_scan_pack')
        ->and($checkout->sessions[0]['metadata'])->toMatchArray(['product_name' => '15 scans'])
        ->and($checkout->sessions[0]['submit_message'])->toContain('activation link')
        ->and(PlanPurchase::query()->sole()->placement)->toBe($placement);
})->with([
    'first scan, from the sheet' => [1, 'result_bar'],
    'first scan, from the plan card' => [1, 'result'],
    'last free scan, from the sheet' => [2, 'result_bar'],
    'last free scan, from the plan card' => [2, 'result'],
]);

it('lets the guest retry checkout from the same meal after an inline failure', function (): void {
    $checkout = FakeGuestCheckout::install();
    $checkout->failNextWith = 409;
    sellPhotoPlans();
    stubResultPhotoAllowance(used: 1);
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());
    $token = guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->call('upgrade', 'result')
        ->assertNoRedirect()
        ->assertSeeInOrder([
            'Grilled chicken breast, Steamed rice', 'Get 15 scans for $1.99',
            'Scan another meal', 'Save this meal',
        ])
        ->assertSee('We couldn’t open checkout. Please try again.')
        ->call('upgrade', 'result')
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');

    expect(session('snap_to_track.result.draft'))->toBe($token)
        ->and(PlanPurchase::query()->sole()->free_scans_used)->toBe(1);
    $this->assertDatabaseMissing('snap_analytics_events', ['name' => SnapFunnelStage::FirstPayment->value]);
});

it('keeps the overview first and skips checkout for ineligible viewers', function (PhotoEntitlement $entitlement): void {
    $checkout = FakeGuestCheckout::install();
    $allowance = mock(ManagesPhotoAnalyses::class);
    $allowance->shouldReceive('enabled')->andReturn(true);
    $allowance->shouldReceive('entitlement')->andReturn($entitlement);
    guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->assertSeeInOrder(['Daily calories', 'Macronutrients', 'Grilled chicken breast', 'Save this meal', 'Ingredients and portions'])
        ->assertDontSee('Keep tracking your meals')
        ->assertDontSee('Get 15 scans')
        ->call('upgrade')
        ->assertNoRedirect();

    expect($checkout->sessions)->toBeEmpty();
})->with([
    'before a successful scan' => [new PhotoEntitlement(enabled: true, limit: 2, mode: 'trial')],
    'paid scans remaining' => [new PhotoEntitlement(enabled: true, limit: 15, used: 6, mode: 'pack')],
    'subscriber' => [new PhotoEntitlement(mode: 'premium')],
]);

it('offers a signed-in member the same pack after their first scan', function (): void {
    $checkout = FakeGuestCheckout::install();
    sellPhotoPlans();
    $this->actingAs(User::factory()->create());
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());
    stubResultPhotoAllowance(used: 1);
    guestResultDraft();

    Livewire::test('pages::snap-to-track-result')
        ->call('upgrade', 'result_bar')
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');

    expect($checkout->sessions[0]['price'])->toBe('price_scan_pack');
});

it('keeps the same pack price for meals with different calorie totals', function (): void {
    stubResultPhotoAllowance(used: 1);
    guestResultDraft();
    Livewire::test('pages::snap-to-track-result')->assertSee('Get 15 scans for $1.99');

    $payload = AnalysisDraft::query()->sole()->payload;
    guestResultDraft(['payload' => [...$payload, 'total_calories' => 1089.6]]);

    Livewire::test('pages::snap-to-track-result')
        ->assertSeeInOrder(['1,090 kcal', '15 more meal scans', 'Get 15 scans for $1.99']);
});

it('distinguishes zero from unavailable calories while keeping the offer', function (?float $calories, string $display): void {
    stubResultPhotoAllowance(used: 1);
    $payload = AnalysisDraft::factory()->make()->payload;
    guestResultDraft(['payload' => [...$payload, 'total_calories' => $calories]]);

    Livewire::test('pages::snap-to-track-result')
        ->assertSeeInOrder([$display, 'AI estimate', '15 more meal scans'])
        ->assertDontSee('-calorie meal');
})->with([
    'missing' => [null, '— kcal'],
    'negative' => [-1.0, '— kcal'],
    'zero' => [0.0, '0 kcal'],
    'rounds to zero' => [0.4, '0 kcal'],
]);
