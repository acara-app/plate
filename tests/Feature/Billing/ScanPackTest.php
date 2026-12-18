<?php

declare(strict_types=1);

use App\Actions\Billing\BuildSnapFunnelReport;
use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Data\Billing\PhotoAnalysisContext;
use App\Data\FoodAnalysisData;
use App\Exceptions\Billing\PhotoLimitExceeded;
use App\Models\AnalysisDraft;
use App\Models\PlanPurchase;
use App\Models\SnapPhotoRequest;
use App\Models\User;
use App\Notifications\PlanPurchaseClaimLinkNotification;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Helpers\FakeGuestCheckout;

it('activates one paid pack from an emailed link on another device without a subscription', function (int $used, bool $scanWhilePending, int $remaining): void {
    Notification::fake();
    $checkout = FakeGuestCheckout::install();
    sellPhotoPlans();
    $guest = (string) Str::uuid();
    session()->put('snap_to_track.analysis_guest_id', $guest);
    $access = resolve(ManagesPhotoAnalyses::class);
    $meal = FoodAnalysisData::from(AnalysisDraft::factory()->make()->payload);

    for ($scan = 0; $scan < $used; $scan++) {
        $access->analyze(new PhotoAnalysisContext(null, $guest, (string) Str::uuid(), 'public_snap_to_track', 'meal'), fn () => $meal);
    }

    if ($used === 0) {
        $this->withCookie('photo_guest', $guest)->post(route('checkout.scan-pack'))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
    } elseif ($used === 1) {
        $token = Str::random(64);
        AnalysisDraft::factory()->create(['token_hash' => AnalysisDraft::hashToken($token)]);
        session()->put('snap_to_track.result', ['draft' => $token]);
        Livewire::test('pages::snap-to-track-result')->call('upgrade')->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
    } else {
        Livewire::test('pages::snap-to-track')->call('upgrade')->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
    }

    $purchase = PlanPurchase::query()->sole();
    $session = [
        'id' => $purchase->stripe_checkout_session_id, 'client_reference_id' => $purchase->id,
        'mode' => 'payment', 'metadata' => $checkout->sessions[0]['metadata'], 'payment_intent' => 'pi_pack',
        'amount_subtotal' => 199, 'amount_total' => 199, 'currency' => 'usd', 'customer_details' => ['email' => 'buyer@example.com'],
    ];
    sendSignedStripeWebhook(['type' => 'checkout.session.completed', 'livemode' => false, 'data' => ['object' => $session + ['payment_status' => 'unpaid']]])->assertSuccessful();
    expect($purchase->refresh()->isPaid())->toBeFalse();

    if ($scanWhilePending) {
        $access->analyze(new PhotoAnalysisContext(null, $guest, (string) Str::uuid(), 'public_snap_to_track', 'meal'), fn () => $meal);
    }

    $paid = ['type' => 'checkout.session.async_payment_succeeded', 'livemode' => false, 'data' => ['object' => $session + ['payment_status' => 'paid']]];
    sendSignedStripeWebhook($paid)->assertSuccessful();
    sendSignedStripeWebhook($paid)->assertSuccessful();
    $notification = Notification::sent(new AnonymousNotifiable, PlanPurchaseClaimLinkNotification::class)->sole();

    $report = resolve(BuildSnapFunnelReport::class)->handle(CarbonImmutable::yesterday(), CarbonImmutable::now(), includeInternal: true);
    expect($report->scanPacks['by_free_scans_used'][$used])->toBe(['viewers' => 1, 'paid' => 1]);

    $this->flushSession();
    $this->get($notification->link)->assertRedirect(route('snap-to-track.activate'));
    Livewire::test('pages::snap-to-track-activate')->set('acceptedDisclaimer', true)->set('healthDataConsent', true)->call('activate')->assertHasNoErrors();

    $buyer = User::query()->sole();
    expect($buyer->hasVerifiedEmail())->toBeTrue()
        ->and($buyer->hasActiveSubscription())->toBeFalse()
        ->and($purchase->refresh()->free_scans_used)->toBe($used)
        ->and($access->entitlement($buyer, null)->remaining)->toBe($remaining);

    expect($access->entitlement(null, $guest)->offersScanPack())->toBeFalse();

    for ($balance = $remaining; $balance > 15; $balance--) {
        $access->analyze(new PhotoAnalysisContext($buyer, null, (string) Str::uuid(), 'app', 'meal'), fn () => $meal);
        expect($purchase->scans()->count())->toBe(0);
    }

    $this->actingAs($buyer)->get(route('snap-to-track.index'))->assertInertia(fn ($page) => $page->where('photoAllowance.remaining', 15));
    Livewire::test('pages::snap-to-track')->assertSee('Meal scans left: 15')->assertDontSee('Get 15 scans')->call('upgrade')->assertNoRedirect();

    config(['cashier.key' => 'pk_live_fake']);
    expect($access->entitlement($buyer, null)->mode)->toBe('trial');
})->with([
    'directly from pricing before scanning' => [0, false, 17],
    'after one free scan' => [1, false, 16],
    'second scan used during checkout' => [1, true, 15],
    'after both free scans' => [2, false, 15],
]);

it('reserves the last scan once, releases it on failure and allows another pack after success', function (): void {
    sellPhotoPlans();
    FakeGuestCheckout::install();
    $user = User::factory()->create();
    $pack = PlanPurchase::factory()->claimed($user)->create(['subscription_product_id' => null, 'stripe_subscription_id' => null, 'stripe_payment_intent_id' => 'pi_pack', 'livemode' => false]);
    SnapPhotoRequest::factory()->count(14)->create(['period_id' => null, 'scan_pack_id' => $pack->id, 'status' => 'succeeded']);
    $access = resolve(ManagesPhotoAnalyses::class);
    $scan = fn () => new PhotoAnalysisContext($user, null, (string) Str::uuid(), 'public_snap_to_track', 'meal');
    $meal = FoodAnalysisData::from(AnalysisDraft::factory()->make()->payload);

    expect(fn () => $access->analyze($scan(), fn () => throw new RuntimeException('Failed')))->toThrow('Failed');
    expect($access->entitlement($user, null)->remaining)->toBe(1);

    $access->analyze($scan(), function () use ($access, $scan, $meal) {
        expect(fn () => $access->analyze($scan(), fn () => $meal))->toThrow(PhotoLimitExceeded::class);

        return $meal;
    });

    expect($access->entitlement($user, null)->remaining)->toBe(0);
    Livewire::actingAs($user)->test('pages::snap-to-track')->call('upgrade')->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_guest_1');
});

it('separates live repeat orders and refunds from test, staff and subscription purchases', function (): void {
    sellPhotoPlans();
    config(['cashier.key' => 'pk_live_fake', 'sponsors.admin_emails' => ['staff@example.com']]);
    $pack = PlanPurchase::factory()->paid()->state(['subscription_product_id' => null, 'stripe_subscription_id' => null, 'livemode' => true]);
    $pack->create(['livemode' => false]);
    $pack->create(['email' => 'staff@example.com']);
    PlanPurchase::factory()->paid()->create();
    $pack->create(['free_scans_used' => 1]);
    $repeat = $pack->create(['free_scans_used' => 2, 'stripe_payment_intent_id' => 'pi_refund']);
    sendSignedStripeWebhook(['type' => 'charge.refunded', 'livemode' => true, 'data' => ['object' => [
        'metadata' => ['scan_pack' => $repeat->id], 'payment_intent' => 'pi_refund', 'amount_refunded' => 199, 'refunded' => true,
    ]]])->assertSuccessful();

    $report = resolve(BuildSnapFunnelReport::class)->handle(CarbonImmutable::yesterday(), CarbonImmutable::now());
    expect($report->scanPacks)->toMatchArray(['paid' => 2, 'repeat' => 1, 'refunded' => 1])
        ->and(array_column($report->scanPacks['by_free_scans_used'], 'paid'))->toBe([0, 1, 1])
        ->and($report->purchases['paid'])->toBe(1);
});
