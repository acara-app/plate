<?php

declare(strict_types=1);

use App\Ai\Agents\FoodPhotoAnalyzerAgent;
use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Contracts\Services\StripeServiceContract;
use App\Data\Billing\PhotoAnalysisContext;
use App\Data\Billing\PhotoEntitlement;
use App\Data\Billing\PhotoModel;
use App\Data\Billing\PhotoOffer;
use App\Data\FoodAnalysisData;
use App\Enums\PhotoPlan;
use App\Enums\SnapFunnelStage;
use App\Jobs\ProcessPhotoAnalysis;
use App\Models\AnalysisDraft;
use App\Models\PhotoAnalysisRequest;
use App\Models\PlanPurchase;
use App\Models\SnapAnalyticsEvent;
use App\Models\SnapJourney;
use App\Models\SubscriptionProduct;
use App\Models\User;
use App\Notifications\PlanPurchaseClaimLinkNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Queue\TimeoutExceededException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Mockery\MockInterface;
use RyanChandler\LaravelCloudflareTurnstile\Contracts\ClientInterface;
use RyanChandler\LaravelCloudflareTurnstile\Facades\Turnstile;
use Tests\Helpers\FakeGuestCheckout;

beforeEach(function (): void {
    RateLimiter::clear('snap-to-track:127.0.0.1');
    RateLimiter::clear('snap-to-track-upload:127.0.0.1');
    Turnstile::fake();
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [['name' => 'Grilled chicken', 'calories' => 280, 'protein' => 52, 'carbs' => 0, 'fat' => 6, 'portion' => '1 breast']],
        'total_calories' => 280, 'total_protein' => 52, 'total_carbs' => 0, 'total_fat' => 6, 'confidence' => 82,
    ]]);
    Queue::fake([ProcessPhotoAnalysis::class]);
});

function offerStarterInSnapJourney(SubscriptionProduct $starter, int $used): void
{
    app()->instance(ManagesPhotoAnalyses::class, new readonly class($starter, $used) implements ManagesPhotoAnalyses
    {
        public function __construct(private SubscriptionProduct $starter, private int $used) {}

        public function enabled(): bool
        {
            return true;
        }

        public function entitlement(?User $user, ?string $guestId): PhotoEntitlement
        {
            return new PhotoEntitlement(true, 2, $this->used, null, 'trial', true, new PhotoOffer($this->starter->id, $this->starter->name, $this->starter->formatted_price));
        }

        public function analyze(PhotoAnalysisContext $context, Closure $analyze): FoodAnalysisData
        {
            return $analyze(PhotoModel::standard());
        }
    });
}

function fakeSnapJourneyCheckout(): ArrayObject
{
    $metadata = new ArrayObject;

    test()->mock(StripeServiceContract::class, function (MockInterface $stripe) use ($metadata): void {
        $stripe->shouldReceive('hasActiveSubscription')->andReturnFalse();
        $stripe->shouldReceive('hasIncompletePayment')->andReturnFalse();
        $stripe->shouldReceive('getPriceIdFromLookupKey')->andReturn('price_starter');
        $stripe->shouldReceive('createSubscriptionCheckout')->andReturnUsing(function (User $user, string $type, string $price, string $success, string $cancel, array $checkoutMetadata) use ($metadata): string {
            $metadata->exchangeArray($checkoutMetadata);

            return 'https://checkout.stripe.com/c/pay/cs_test_snap';
        });
    });

    return $metadata;
}

function analyzeSnapJourneyPhoto(): Testable
{
    return Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', ClientInterface::RESPONSE_DUMMY_TOKEN)
        ->set('photo', UploadedFile::fake()->image('meal.jpg'))
        ->call('analyze');
}

function snapFunnelReport(array $options = []): array
{
    Artisan::call('snap:funnel-report', ['--json' => true, ...$options]);

    return json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
}

function snapFunnelSteps(array $report, string $path): array
{
    return array_column($report['paths'][$path], 'journeys');
}

function snapJourneyWithEvents(array $events, array $attributes = []): SnapJourney
{
    $journey = SnapJourney::factory()->create(['started_at' => now()->subDays(10), 'expires_at' => now()->subDays(3), ...$attributes]);

    foreach ($events as $event) {
        SnapAnalyticsEvent::factory()->create([
            'journey_id' => $journey->id,
            'event_key' => $event[0]->value.':'.Str::uuid(),
            'name' => $event[0]->value,
            'properties' => $event[1] ?? [],
            'created_at' => $event[2] ?? $journey->started_at,
        ]);
    }

    return $journey;
}

it('follows a member who signs in before paying from a selected photo to a payment confirmed after they leave Stripe', function (): void {
    $starter = sellPhotoPlans();
    $guest = (string) Str::uuid();
    User::factory()->withoutTwoFactor()->create(['email' => 'snap-member@example.com']);
    session()->put('snap_to_track.analysis_guest_id', $guest);
    $this->withCookie('photo_guest', $guest)->withoutVite();

    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148')
        ->get(route('snap-to-track', ['utm_source' => 'Newsletter']))
        ->assertOk();
    $scanner = analyzeSnapJourneyPhoto();
    app()->call([new ProcessPhotoAnalysis(PhotoAnalysisRequest::query()->sole()->id), 'handle']);
    $scanner->call('refreshAnalysis')->assertRedirect(route('snap-to-track.result'));

    offerStarterInSnapJourney($starter, used: 2);
    Livewire::test('pages::snap-to-track-result')
        ->call('offerViewed', 'result')
        ->call('signInForPlan')
        ->assertRedirect(route('checkout.start', ['product' => $starter->id, 'returning' => 1]));

    $this->get(route('checkout.start', ['product' => $starter->id, 'returning' => 1]))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => 'snap-member@example.com', 'password' => 'password'])
        ->assertRedirect(route('checkout.subscription', absolute: false));
    $metadata = fakeSnapJourneyCheckout();
    $this->post(route('checkout.subscription.store'), ['product_id' => $starter->id, 'billing_interval' => 'monthly'])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_snap');

    Auth::logout();
    $this->flushSession();
    $buyer = User::query()->sole();
    $buyer->update(['stripe_id' => 'cus_snap']);
    DB::table('subscriptions')->insert([
        'user_id' => $buyer->id, 'type' => 'starter', 'stripe_id' => 'sub_snap', 'stripe_status' => 'active',
        'stripe_price' => 'price_starter', 'quantity' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $paidInvoice = ['id' => 'evt_first_payment', 'type' => 'invoice.paid', 'livemode' => true, 'data' => ['object' => [
        'customer' => 'cus_snap', 'status' => 'paid', 'amount_paid' => 299, 'currency' => 'usd', 'billing_reason' => 'subscription_create',
        'parent' => ['subscription_details' => ['subscription' => 'sub_snap', 'metadata' => $metadata->getArrayCopy()]],
    ]]];
    sendSignedStripeWebhook($paidInvoice)->assertSuccessful();
    sendSignedStripeWebhook($paidInvoice)->assertSuccessful();

    $report = snapFunnelReport();

    expect(SnapJourney::query()->sole())
        ->device->toBe('mobile')
        ->acquisition_source->toBe('newsletter')
        ->and(snapFunnelSteps($report, 'scan'))->toBe([1, 1, 1, 1])
        ->and(snapFunnelSteps($report, 'upgrade'))->toBe([1, 1, 1])
        ->and($report['raw_events'])->toMatchArray([
            SnapFunnelStage::ResultViewed->value => 1,
            SnapFunnelStage::FirstPayment->value => 1,
        ])
        ->and($report['payments'])->toMatchArray(['live' => 1, 'attributed' => 1, 'subscriptions' => 1, 'subscriptions_paid' => 1]);
});

it('keeps the device and campaign of a guest whose session expired while the page stayed open', function (): void {
    sellPhotoPlans();
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());

    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Mobile/15E148',
        'Referer' => route('snap-to-track', ['utm_source' => 'Newsletter']),
    ])->post(route('profile.timezone.update'), ['timezone' => 'Europe/Madrid'])->assertSuccessful();
    analyzeSnapJourneyPhoto();

    expect(SnapJourney::query()->sole())
        ->device->toBe('mobile')
        ->acquisition_source->toBe('newsletter');
});

it('lets a guest buy Starter from the result and activate it from the emailed link', function (): void {
    Notification::fake();
    $checkout = FakeGuestCheckout::install();
    $starter = sellPhotoPlans();
    $draft = Str::random(64);
    AnalysisDraft::factory()->create(['token_hash' => AnalysisDraft::hashToken($draft)]);
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());
    session()->put('snap_to_track.result', ['draft' => $draft, 'request_id' => (string) Str::uuid()]);
    offerStarterInSnapJourney($starter, used: 2);

    Livewire::test('pages::snap-to-track-result')
        ->call('upgrade', 'result')
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
    sendSignedStripeWebhook(paidGuestPurchaseWebhook($checkout->subscriptionMetadata()))->assertSuccessful();
    sendSignedStripeWebhook(paidGuestPurchaseWebhook($checkout->subscriptionMetadata()))->assertSuccessful();

    $link = null;
    Notification::assertSentOnDemandTimes(PlanPurchaseClaimLinkNotification::class, 1);
    Notification::assertSentOnDemand(PlanPurchaseClaimLinkNotification::class, function (PlanPurchaseClaimLinkNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$link): bool {
        $link = $notification->link;

        return $notifiable->routes['mail'] === 'buyer@example.com';
    });

    $this->get($link)->assertRedirect(route('snap-to-track.activate'));
    Livewire::test('pages::snap-to-track-activate')
        ->set('acceptedDisclaimer', true)
        ->set('healthDataConsent', true)
        ->call('activate')
        ->assertSee('Save this meal');

    $buyer = User::query()->sole();
    $report = snapFunnelReport();

    expect($buyer)
        ->email->toBe('buyer@example.com')
        ->stripe_id->toBe('cus_guest')
        ->and($buyer->hasVerifiedEmail())->toBeTrue()
        ->and($buyer->hasActiveSubscription())->toBeTrue()
        ->and(Auth::id())->toBe($buyer->id)
        ->and(snapFunnelSteps($report, 'upgrade'))->toBe([1, 1, 1])
        ->and($report['raw_events'])->toMatchArray([
            SnapFunnelStage::FirstPayment->value => 1,
            SnapFunnelStage::PurchaseClaimed->value => 1,
        ])
        ->and($report['payments'])->toMatchArray(['live' => 1, 'attributed' => 1])
        ->and(SnapAnalyticsEvent::query()->whereIn('name', [SnapFunnelStage::UpgradeClicked->value, SnapFunnelStage::CheckoutStarted->value])->pluck('properties')->pluck('free_scans_used')->all())->toBe([2, 2]);
});

it('attributes a guest payment to the pricing offer only after Stripe confirms the invoice', function (): void {
    Notification::fake();
    $pro = sellPhotoPlans(PhotoPlan::SnapPro);
    $checkout = FakeGuestCheckout::install();
    $pricing = $this->get(route('pricing', ['utm_source' => 'newsletter']))->assertOk();
    $this->withCookie('photo_guest', $pricing->getCookie('photo_guest')->getValue());

    $this->get(route('checkout.subscription', ['plan' => 'snap-pro']))->assertOk();
    $this->post(route('checkout.subscription.store'), ['product_id' => $pro->id, 'placement' => 'pricing'])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
    $session = $checkout->sessions[0];
    $this->get($session['success_url'])->assertOk();

    $journey = SnapJourney::query()->sole();
    expect($journey->acquisition_source)->toBe('newsletter')
        ->and($session['price'])->toBe($pro->stripe_price_id)
        ->and($session['metadata'])->toMatchArray(['product_name' => 'Snap Pro', 'snap_journey' => $journey->id]);
    $this->assertDatabaseMissing('snap_analytics_events', ['name' => SnapFunnelStage::FirstPayment->value]);
    foreach ([SnapFunnelStage::OfferViewed, SnapFunnelStage::UpgradeClicked, SnapFunnelStage::CheckoutClicked, SnapFunnelStage::CheckoutStarted] as $stage) {
        expect($journey->events()->where('name', $stage->value)->sole()->properties)
            ->toMatchArray(['plan' => 'snap-pro', 'placement' => 'pricing']);
    }

    $invoice = paidGuestPurchaseWebhook($session['metadata']);
    $invoice['data']['object']['amount_paid'] = 900;
    sendSignedStripeWebhook($invoice)->assertSuccessful();

    expect($journey->events()->where('name', SnapFunnelStage::FirstPayment->value)->sole()->properties)
        ->toMatchArray(['plan' => 'snap-pro', 'amount' => 900]);
});

it('shows an abandoned guest checkout from the limit wall without inventing a payment', function (): void {
    FakeGuestCheckout::install();
    $starter = sellPhotoPlans();
    $guest = (string) Str::uuid();
    session()->put('snap_to_track.analysis_guest_id', $guest);
    offerStarterInSnapJourney($starter, used: 2);

    Livewire::test('pages::snap-to-track')->call('upgrade')->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
    $this->withCookie('photo_guest', $guest)->withoutVite()
        ->get(route('snap-to-track.purchase', ['checkout' => 'cancelled']))
        ->assertSee('Your checkout is waiting');

    $report = snapFunnelReport(['--by' => 'placement']);

    expect(snapFunnelSteps($report, 'upgrade'))->toBe([1, 1, 0])
        ->and(array_keys($report['segments']))->toBe(['wall'])
        ->and(array_column($report['problems'], 'journeys', 'label'))->toMatchArray([
            'Checkout cancelled' => 1,
            'Checkout opened, never returned or paid' => 0,
        ]);
});

it('reports an interrupted analysis as an error and its retry as the same journey', function (): void {
    sellPhotoPlans();
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());

    $scanner = analyzeSnapJourneyPhoto();
    new ProcessPhotoAnalysis(PhotoAnalysisRequest::query()->sole()->id)->failed(new TimeoutExceededException);
    $scanner->call('refreshAnalysis')->call('retryAnalysis');
    app()->call([new ProcessPhotoAnalysis(PhotoAnalysisRequest::query()->latest('id')->firstOrFail()->id), 'handle']);

    $report = snapFunnelReport();

    expect($report['journeys'])->toBe(1)
        ->and($report['raw_events'][SnapFunnelStage::AnalysisRequested->value])->toBe(2)
        ->and(array_column($report['problems'], 'journeys', 'label'))->toMatchArray([
            'Analysis failed · timeout' => 1,
            'Analysis requested, no outcome recorded' => 0,
        ]);
});

it('records the free save path from the guest result', function (): void {
    $starter = sellPhotoPlans();
    $draft = Str::random(64);
    AnalysisDraft::factory()->create(['token_hash' => AnalysisDraft::hashToken($draft)]);
    session()->put('snap_to_track.analysis_guest_id', (string) Str::uuid());
    session()->put('snap_to_track.result', ['draft' => $draft, 'request_id' => (string) Str::uuid()]);
    offerStarterInSnapJourney($starter, used: 1);

    Livewire::test('pages::snap-to-track-result')->call('save', 'register')->assertRedirect(route('register'));

    expect(snapFunnelSteps(snapFunnelReport(), 'save'))->toBe([1, 1, 0, 0]);
});

it('counts each completed journey once when checkout follows a view of the result card', function (): void {
    $view = [SnapFunnelStage::OfferViewed, ['placement' => 'result']];
    $checkout = [SnapFunnelStage::CheckoutStarted, ['placement' => 'result']];
    snapJourneyWithEvents([$view, $view, $checkout, $checkout]);
    snapJourneyWithEvents([$view, [SnapFunnelStage::CheckoutStarted, ['placement' => 'result_bar']]]);
    snapJourneyWithEvents([$checkout, $view]);
    snapJourneyWithEvents([[SnapFunnelStage::OfferViewed, ['placement' => 'result_bar']], $checkout]);
    snapJourneyWithEvents([$view, $checkout], ['expires_at' => now()->addDay()]);

    $report = snapFunnelReport(['--days' => 30]);

    expect($report['result_offer'])->toBe(['viewers' => 3, 'checkouts' => 1]);
    $this->artisan('snap:funnel-report', ['--days' => 30])->expectsOutputToContain('1 of 3 viewers opened checkout (33.33%)')->assertSuccessful();
});

it('reports conversion and checkouts by placement only for journeys past their window', function (): void {
    $result = [SnapFunnelStage::ResultViewed];
    $paidLater = [SnapFunnelStage::FirstPayment, ['live' => true], now()->subDays(2)];
    snapJourneyWithEvents([$result, [SnapFunnelStage::CheckoutStarted, ['placement' => 'result_bar', 'free_scans_used' => 1]], $paidLater]);
    snapJourneyWithEvents([$result, [SnapFunnelStage::CheckoutStarted, ['placement' => 'result_bar', 'free_scans_used' => 2]]]);
    snapJourneyWithEvents([$result, [SnapFunnelStage::CheckoutStarted, ['placement' => 'wall', 'free_scans_used' => 2]], $paidLater]);
    snapJourneyWithEvents([$result, [SnapFunnelStage::CheckoutStarted, ['placement' => 'result', 'free_scans_used' => 2]], [SnapFunnelStage::FirstPayment, ['live' => false]]]);
    snapJourneyWithEvents([$result, [SnapFunnelStage::FirstPayment, ['live' => true]]], ['internal' => true]);
    snapJourneyWithEvents([$result, [SnapFunnelStage::FirstPayment, ['live' => true]]], ['started_at' => now()->subDay(), 'expires_at' => now()->addDays(6)]);

    $report = snapFunnelReport(['--days' => 30]);

    expect($report['conversion'])->toBe(['journeys' => 3, 'paid' => 2])
        ->and($report['placements'])->toBe([
            'result_bar · after 1 free scan' => ['checkouts' => 1, 'payments' => 1],
            'result_bar · after 2 free scans' => ['checkouts' => 1, 'payments' => 0],
            'wall · after 2 free scans' => ['checkouts' => 1, 'payments' => 1],
        ]);
    $this->artisan('snap:funnel-report', ['--days' => 30])->expectsOutputToContain('result_bar · after 1 free scan')->assertSuccessful();
});

it('reports activation of paid guest purchases and every purchase still open', function (): void {
    PlanPurchase::factory()->claimed(User::factory()->create())->create();
    PlanPurchase::factory()->claimed(User::factory()->create())->create(['claim_method' => 'google']);
    PlanPurchase::factory()->paid()->create(['cancelled_at' => now()]);
    PlanPurchase::factory()->paid()->create(['claim_conflict' => 'active_plan', 'paid_at' => now()->subDays(3)]);
    PlanPurchase::factory()->paid()->create(['paid_at' => now()->subHours(2)]);
    PlanPurchase::factory()->paid()->create(['paid_at' => now()->subDays(40)]);
    PlanPurchase::factory()->paid()->create(['snap_journey_id' => SnapJourney::factory()->create(['internal' => true])]);
    $testPurchase = PlanPurchase::factory()->paid()->create();
    SnapAnalyticsEvent::factory()->create(['name' => SnapFunnelStage::FirstPayment->value, 'event_key' => SnapFunnelStage::FirstPayment->value.':'.$testPurchase->stripe_subscription_id, 'properties' => ['live' => false]]);

    $report = snapFunnelReport(['--days' => 30]);

    expect($report['purchases'])->toBe(['paid' => 5, 'claimed' => ['email_link' => 1, 'google' => 1], 'cancelled' => 1, 'open' => 2])
        ->and($report['open_purchases'])->toBe([
            'waiting' => ['under 1 hour' => 0, '1–24 hours' => 1, '1–7 days' => 0, '7–30 days' => 0, 'over 30 days' => 1],
            'support' => ['active_plan' => 1],
        ]);
});

it('leaves staff journeys out of the funnel unless asked', function (): void {
    sellPhotoPlans();
    config(['sponsors.admin_emails' => ['staff@example.com']]);
    $guest = (string) Str::uuid();
    session()->put('snap_to_track.analysis_guest_id', $guest);
    SnapJourney::factory()->create(['guest_hash' => hash('sha256', $guest)]);
    User::factory()->withoutTwoFactor()->create(['email' => 'staff@example.com']);

    $this->withCookie('photo_guest', $guest)->post(route('login.store'), ['email' => 'staff@example.com', 'password' => 'password']);

    expect(snapFunnelReport()['journeys'])->toBe(0)
        ->and(snapFunnelReport(['--include-internal' => true])['journeys'])->toBe(1);
});

it('prints the funnel and the stage definitions', function (): void {
    $this->artisan('snap:funnel-report', ['--by' => 'device'])
        ->expectsOutputToContain('Upgrade path (from offer viewed)')
        ->expectsOutputToContain('Raw event (repeats included, not unique journeys)')
        ->expectsOutputToContain('Open guest purchases now (any payment date)')
        ->expectsOutputToContain('2026-10-24: Umami events changed meaning')
        ->assertSuccessful();

    $this->artisan('snap:funnel-report', ['--definitions' => true])
        ->expectsOutputToContain(SnapFunnelStage::FirstPayment->value)
        ->assertSuccessful();
});

it('attributes one completed checkout to the visible headline despite repeated impressions, clicks and webhook deliveries', function (): void {
    config(['acara.snap.headline_start' => today()->subDay()->toDateString()]);
    FakeGuestCheckout::install();
    offerStarterInSnapJourney(sellPhotoPlans(), used: 1);
    $token = Str::random(64);
    AnalysisDraft::factory()->create(['token_hash' => AnalysisDraft::hashToken($token)]);
    session()->put('snap_to_track.analysis_guest_id', '00000000-0000-4000-8000-000000000000');
    session()->put('snap_to_track.result', ['draft' => $token, 'request_id' => (string) Str::uuid()]);

    Livewire::test('pages::snap-to-track-result')
        ->call('offerViewed', 'result_bar')
        ->call('offerViewed', 'result')
        ->call('offerViewed', 'result')
        ->call('upgrade', 'result')
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
    Livewire::test('pages::snap-to-track-result')->call('upgrade', 'result');
    $webhook = ['type' => 'checkout.session.completed', 'livemode' => true, 'data' => ['object' => ['id' => 'cs_test_guest_1']]];
    sendSignedStripeWebhook($webhook)->assertSuccessful();
    sendSignedStripeWebhook($webhook)->assertSuccessful();

    $this->artisan('snap:headline-report')->expectsOutputToContain('Decision: pending')->assertSuccessful();
    Artisan::call('snap:headline-report', ['--json' => true]);
    $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    expect($report['arms']['A']['checkout_starts']['denominator'])->toBe(0)
        ->and($report['arms']['B']['checkout_starts'])->toBe(['count' => 1, 'denominator' => 1, 'percent' => 100])
        ->and($report['arms']['B']['upgrade_clicks']['count'])->toBe(1)
        ->and($report['arms']['B']['checkout_completions']['count'])->toBe(1)
        ->and($report['arms']['B']['first_payments']['denominator'])->toBe(0);
    expect(SnapAnalyticsEvent::query()->where('name', SnapFunnelStage::CheckoutCompleted->value)->count())->toBe(1);
});

it('compares concurrent exposed journeys only and closes the payment window seven days after journey start', function (): void {
    config(['acara.snap.headline_start' => today()->subDays(100)->toDateString()]);
    $start = today()->subDays(40);
    $journey = ['started_at' => $start, 'expires_at' => $start->copy()->addWeek()];
    $a = ['placement' => 'result', 'headline_arm' => 'A'];
    $b = ['placement' => 'result', 'headline_arm' => 'B'];
    $view = [SnapFunnelStage::HeadlineExposed, $a];
    $checkout = [SnapFunnelStage::CheckoutStarted, $a + ['purchase_id' => 'first']];
    $paid = [SnapFunnelStage::FirstPayment, ['live' => true]];
    snapJourneyWithEvents([$view, $checkout, $checkout, [SnapFunnelStage::MealSaved], $paid], $journey);
    snapJourneyWithEvents([$checkout, $view, [SnapFunnelStage::CheckoutStarted, ['placement' => 'result_bar']], [...$paid, $start->copy()->addWeek()]], $journey);
    snapJourneyWithEvents([[SnapFunnelStage::HeadlineExposed, $b], $checkout, [SnapFunnelStage::CheckoutStarted, ['placement' => 'result']]], $journey);
    snapJourneyWithEvents([[SnapFunnelStage::OfferViewed, $a], $checkout], $journey);
    snapJourneyWithEvents([$view, $checkout], $journey + ['internal' => true]);
    snapJourneyWithEvents([$view, [SnapFunnelStage::FirstPayment, ['live' => false]]], $journey);

    Artisan::call('snap:headline-report', ['--json' => true]);
    $report = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

    expect($report['decision'])->toBe('inconclusive')
        ->and($report['arms']['A']['checkout_starts'])->toBe(['count' => 1, 'denominator' => 2, 'percent' => 50])
        ->and($report['arms']['A']['meal_saves']['count'])->toBe(1)
        ->and($report['arms']['A']['first_payments'])->toBe(['count' => 1, 'denominator' => 2, 'percent' => 50])
        ->and($report['arms']['B']['checkout_starts'])->toBe(['count' => 0, 'denominator' => 1, 'percent' => 0]);
});
