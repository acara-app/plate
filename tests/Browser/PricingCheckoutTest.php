<?php

declare(strict_types=1);

use App\Enums\PhotoPlan;
use App\Models\User;
use App\Services\Billing\PhotoPlanCatalog;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\Helpers\FakeGuestCheckout;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

it('submits the plan a guest chose on the public pricing page', function (PhotoPlan $plan): void {
    $starter = sellPhotoPlans();
    $pro = sellPhotoPlans(PhotoPlan::SnapPro);
    $selected = $plan === PhotoPlan::Starter ? $starter : $pro;
    $checkout = FakeGuestCheckout::install();
    $checkout->failNextWith = 409;

    $page = visit(route('pricing', absolute: false))
        ->click("Get {$selected->name}")
        ->assertSeeIn('#selected-plan-heading', "Continue with {$selected->name}")
        ->assertSeeIn('[aria-labelledby="selected-plan-heading"]', $selected->formatted_price.'/month');

    $page->script(<<<'JS'
        window.umami = { track: (name, data) => {
            if (name === 'pricing_checkout_click') {
                window.checkoutClick = [data.plan, data.product_id, data.audience, data.interval, data.placement];
            }
        }};
        document.addEventListener('inertia:before', ({ detail: { visit } }) => {
            if (visit.method === 'post') window.checkoutRequest = [visit.data.product_id, visit.data.placement];
        });
        JS);

    $page->click('[aria-labelledby="selected-plan-heading"] button')
        ->assertScript('window.checkoutRequest', [$selected->id, 'pricing'])
        ->assertScript('window.checkoutClick', [$plan->value, $selected->id, 'guest', 'monthly', 'pricing'])
        ->assertSee(__('common.checkout_subscription.photo_plan.checkout_error'))
        ->assertNoJavaScriptErrors();

    expect($checkout->sessions)->toHaveCount(1)
        ->and($checkout->sessions[0]['price'])->toBe($selected->stripe_price_id)
        ->and($checkout->sessions[0]['metadata']['product_name'])->toBe($selected->name);
})->with(PhotoPlan::cases());

it('lets a guest choose another plan if their pricing offer is withdrawn before payment', function (bool $deleted): void {
    sellPhotoPlans();
    $pro = sellPhotoPlans(PhotoPlan::SnapPro);
    $checkout = FakeGuestCheckout::install();
    $page = visit(route('pricing', absolute: false))
        ->click('Get Snap Pro')
        ->assertSeeIn('#selected-plan-heading', 'Continue with Snap Pro');

    if ($deleted) {
        $pro->delete();
    } else {
        $pro->update(['purchasable' => false]);
    }
    app()->forgetInstance(PhotoPlanCatalog::class);

    $page->click('[aria-labelledby="selected-plan-heading"] button')
        ->assertSee(__('common.checkout_subscription.photo_plan.unavailable'))
        ->assertQueryStringMissing('plan')
        ->assertSee('Starter')
        ->assertDontSee('Snap Pro')
        ->assertNoJavaScriptErrors();

    expect($checkout->sessions)->toBeEmpty();
})->with(['off sale' => false, 'removed from the catalog' => true]);

it('opens the one-time checkout from either pricing table', function (bool $member): void {
    sellPhotoPlans();
    sellPhotoPlans(PhotoPlan::SnapPro);
    $checkout = FakeGuestCheckout::install();
    $checkout->failNextWith = 409;

    if ($member) {
        $this->actingAs(User::factory()->create(['privacy_version' => config('acara.privacy_policy_version')])->refresh());
    }

    $page = visit(route($member ? 'checkout.subscription' : 'pricing', absolute: false))
        ->resize(390, 844)
        ->assertSee('Free scans')
        ->assertSeeIn('h2:has-text("15 scans")', '15 scans')
        ->assertSee('Starter')
        ->assertSee('Snap Pro')
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->click('Get 15 scans for $1.99');

    if (! $member) {
        $page->assertSeeIn('#selected-plan-heading', '15 scans')
            ->assertSee('US$1.99 — One-time payment')
            ->assertDontSee('/month')
            ->click('Continue to payment');
    }

    $page->assertSee(__('common.checkout_subscription.photo_plan.checkout_error'))
        ->assertNoJavaScriptErrors();

    expect($checkout->sessions)->toHaveCount(1)
        ->and($checkout->sessions[0]['price'])->toBe('price_scan_pack');
})->with(['in the app' => true, 'public pricing' => false]);
