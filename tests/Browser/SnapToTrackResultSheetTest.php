<?php

declare(strict_types=1);

use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Data\Billing\PhotoEntitlement;
use App\Data\Billing\PhotoOffer;
use App\Enums\SnapFunnelStage;
use App\Models\AnalysisDraft;
use App\Models\SnapAnalyticsEvent;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Pest\Browser\Api\AwaitableWebpage;
use Tests\Helpers\FakeGuestCheckout;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

function openGuestResultWithScansUsed(int $used, string $locale = 'en', int $width = 390, int $height = 844): AwaitableWebpage
{
    $starter = sellPhotoPlans();
    $allowance = test()->mock(ManagesPhotoAnalyses::class);
    $allowance->shouldReceive('enabled')->andReturn(true);
    $allowance->shouldReceive('entitlement')->andReturn(new PhotoEntitlement(
        enabled: true, limit: 2, used: $used, mode: 'trial', canUpgrade: true,
        offer: new PhotoOffer($starter->id, $starter->name, $starter->formatted_price),
    ));

    $token = Str::random(64);
    $payload = AnalysisDraft::factory()->make()->payload;
    foreach (['Cucumber', 'Tomato', 'Avocado', 'Carrot', 'Lettuce', 'Olives', 'Chickpeas', 'Parsley', 'Mint', 'Sesame seeds'] as $ingredient) {
        $payload['items'][] = ['name' => $ingredient, 'portion' => '1 tbsp', 'calories' => 10, 'protein' => 0, 'carbs' => 2.5, 'fat' => 0];
    }
    $payload['total_calories'] += 100;
    $payload['total_carbs'] += 25;
    AnalysisDraft::factory()->create(['token_hash' => AnalysisDraft::hashToken($token), 'payload' => $payload]);
    test()->withSession([
        'snap_to_track.result' => ['draft' => $token, 'request_id' => (string) Str::uuid()],
        'snap_to_track.analysis_guest_id' => (string) Str::uuid(),
    ]);
    session()->save();
    test()->withCookie(config()->string('session.cookie'), session()->getId());

    return visit(route('snap-to-track', absolute: false))
        ->withLocale($locale)
        ->resize($width, $height)
        ->navigate(route('snap-to-track.result', absolute: false));
}

it('offers the pack beside the remaining free scan after ten seconds', function (): void {
    $checkout = FakeGuestCheckout::install();
    $checkout->failNextWith = 409;

    $paidButton = '[role="dialog"] button:has-text("Get 15 scans for $1.99")';
    $page = openGuestResultWithScansUsed(1);
    $page->script('window.snapEvents = []; window.umami = { track: (name, properties) => window.snapEvents.push({ name, ...properties }) };');

    $sheetEvents = "window.snapEvents.filter(event => event.placement === 'result_bar').map(event => [event.name, event.free_scans_used])";

    $page->click('See ingredients and portions')
        ->assertMissing('[role="dialog"]')
        ->assertScript($sheetEvents, [])
        ->wait(8)
        ->assertMissing('[role="dialog"]')
        ->wait(2)
        ->assertSeeIn('[role="dialog"]', '1 free scan remaining')
        ->assertSeeIn('#result-sheet-heading', '15 more meal scans')
        ->assertSeeIn('[role="dialog"]', 'Save my meal for free')
        ->assertSeeIn('[role="dialog"]', 'Use my remaining free scan')
        ->assertVisible($paidButton)
        ->assertDontSee('Starter')
        ->assertScript($sheetEvents, [['snap_to_track_offer_viewed', 1]]);
    expect($checkout->sessions)->toBeEmpty();

    $page->click($paidButton)
        ->assertSeeIn('[role="dialog"] [role="alert"]', 'We couldn’t open checkout. Please try again.')
        ->assertScript($sheetEvents, [['snap_to_track_offer_viewed', 1], ['snap_to_track_upgrade_click', 1]]);
    expect($checkout->sessions)->toHaveCount(1);

    $page->click('[role="dialog"] a:has-text("Use my remaining free scan")')
        ->assertPathIs(route('snap-to-track', absolute: false))
        ->assertNoJavaScriptErrors();
});

it('shows one scan pack impression and lets the guest save for free after both scans', function (): void {
    $page = openGuestResultWithScansUsed(2);
    $page->script('window.sheetViews = []; window.umami = { track: (name, data) => { if (name === "snap_to_track_offer_viewed" && data.placement === "result_bar") window.sheetViews.push(data) } };');

    $page->click('See ingredients and portions')
        ->assertScript('window.sheetViews', [])
        ->wait(10)
        ->assertVisible('[role="dialog"]')
        ->assertSeeIn('#result-sheet-heading', '15 more meal scans')
        ->assertSeeIn('[role="dialog"]', 'Get 15 scans for $1.99')
        ->assertSeeIn('[role="dialog"]', 'View other pricing options')
        ->assertSeeIn('[role="dialog"]', 'Both free scans used')
        ->assertDontSee('Use my remaining free scan')
        ->assertDontSee('Starter')
        ->assertScript('window.sheetViews', [[
            'source' => 'public_snap_to_track',
            'placement' => 'result_bar',
            'variant' => 'baseline',
            'free_scans_used' => 2,
        ]])
        ->click('Save my meal for free')
        ->assertPathIs(route('register', absolute: false))
        ->assertNoJavaScriptErrors();
});

it('opens once after both inline actions leave view following the ten-second delay', function (): void {
    $page = openGuestResultWithScansUsed(1, width: 320, height: 640);
    $save = "Array.from(document.querySelectorAll('button')).find(button => button.innerText.trim() === 'Save this meal')";
    $offer = "document.querySelector('#result-offer-heading')";
    $page->assertScript("$offer.getBoundingClientRect().top < innerHeight")
        ->wait(11)
        ->assertMissing('[role="dialog"]');

    $page->script("$save.scrollIntoView({ block: 'start', behavior: 'instant' })");
    $page->assertScript("$offer.getBoundingClientRect().bottom < 0")
        ->assertScript("$save.getBoundingClientRect().bottom <= innerHeight")
        ->wait(1)
        ->assertMissing('[role="dialog"]')
        ->click('See ingredients and portions')
        ->assertVisible('[role="dialog"]')
        ->click('button[aria-label="Close"]')
        ->assertMissing('[role="dialog"]');

    $page->script('window.scrollTo(0, 0)');
    $page->assertScript('window.scrollY === 0')
        ->click('See ingredients and portions')
        ->wait(1)
        ->assertMissing('[role="dialog"]')
        ->assertNoJavaScriptErrors();

    expect(SnapAnalyticsEvent::query()->where('name', SnapFunnelStage::OfferViewed->value)->get()
        ->pluck('properties.placement')->sort()->values()->all())->toBe(['result', 'result_bar']);
});

it('shows the localized offer between the summary and details and counts it only once in view', function (string $locale, string $headline, int $width): void {
    $page = openGuestResultWithScansUsed(1, $locale, $width, 320);
    $page->assertSeeIn('#result-offer-heading', $headline)
        ->assertSeeIn('#ingredients', 'Sesame seeds')
        ->assertScript('document.querySelector("#result-offer-heading").getBoundingClientRect().top > innerHeight');
    $this->assertDatabaseMissing('snap_analytics_events', ['name' => SnapFunnelStage::OfferViewed->value]);

    $page->script('window.views = []; window.umami = { track: (name, props) => { if (name === "snap_to_track_offer_viewed") window.views.push(props.placement) } };');
    $page->resize($width, 640)
        ->assertScript('window.views', ['result'])
        ->assertScript(<<<'JS'
            (() => {
                const top = id => document.getElementById(id).getBoundingClientRect().top;
                return top('meal-result-heading') < top('result-offer-heading')
                    && top('result-offer-heading') < top('calorie-goal-heading')
                    && top('calorie-goal-heading') < top('ingredients-heading');
            })()
        JS)
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->assertScript('Array.from(document.querySelectorAll("#meal-result button, #meal-result a, #meal-result p, #result-offer-heading")).every(el => el.scrollWidth <= el.clientWidth)')
        ->click('See ingredients and portions')
        ->assertScript('document.querySelector("#result-offer-heading").getBoundingClientRect().bottom < 0');
    $page->script('window.scrollTo(0, 0)');
    $page->assertScript('window.scrollY === 0')
        ->assertScript('window.views', ['result']);

    $page->script("document.documentElement.style.fontSize = '200%'");
    $page->assertScript(<<<'JS'
        (() => {
            const fields = document.querySelectorAll(
                '#meal-result h3, #meal-result dd, #meal-result button, #meal-result a, #meal-result p, #result-offer-heading, #ingredients li, [aria-labelledby="macro-goals-heading"] li'
            );
            return [...fields].every(field => field.clientWidth > 0 && field.scrollWidth <= field.clientWidth + 1);
        })()
    JS)
        ->assertNoJavaScriptErrors();
})->with([
    ['en-US', 'Keep tracking your meals', 320],
    ['mn-MN', 'Хоолоо үргэлжлүүлэн бүртгээрэй', 320],
    ['fr-FR', 'Continuez à suivre vos repas', 320],
    ['en-US', 'Keep tracking your meals', 1280],
]);

it('lets guests reach the inline actions by keyboard and continue for free', function (string $action, string $destination): void {
    $checkout = FakeGuestCheckout::install();
    $page = openGuestResultWithScansUsed(1, width: 320, height: 640);
    $page->keys('See your meal', 'Tab')
        ->assertFocused('#meal-result button:has-text("Get 15 scans for $1.99")')
        ->keys(':focus', 'Tab')
        ->assertFocused('Scan another meal')
        ->keys(':focus', 'Tab')
        ->assertFocused('#meal-result a:has-text("View other pricing options")')
        ->keys(':focus', 'Tab')
        ->assertFocused('Save this meal')
        ->keys($action, 'Enter')
        ->assertPathIs(route($destination, absolute: false))
        ->assertNoJavaScriptErrors();

    expect($checkout->sessions)->toBeEmpty();
    $this->assertDatabaseMissing('snap_analytics_events', ['name' => SnapFunnelStage::UpgradeClicked->value]);
})->with([
    'use the remaining scan' => ['Scan another meal', 'snap-to-track'],
    'save the meal' => ['Save this meal', 'register'],
]);

it('keeps the inline purchase and free scan available when checkout fails to open', function (string $locale, string $message): void {
    $checkout = FakeGuestCheckout::install();
    $checkout->failNextWith = 409;
    $page = openGuestResultWithScansUsed(1, $locale, 320, 640);
    $paidButton = '#meal-result button:has-text("15")';

    $page->click($paidButton)
        ->assertSeeIn('#meal-result [role="alert"]', $message)
        ->assertEnabled($paidButton)
        ->assertVisible('a[aria-describedby="result-free-scans"]')
        ->assertVisible('#result-free-scans')
        ->assertNoJavaScriptErrors();

    expect($checkout->sessions)->toHaveCount(1);
    expect(SnapAnalyticsEvent::query()->where('name', SnapFunnelStage::UpgradeClicked->value)->sole()->properties)
        ->toMatchArray(['placement' => 'result', 'free_scans_used' => 1, 'plan' => '15-scans']);
})->with([
    ['en-US', 'We couldn’t open checkout. Please try again.'],
    ['mn-MN', 'Төлбөрийн хуудас нээгдсэнгүй. Дахин оролдоно уу.'],
    ['fr-FR', 'Impossible d’ouvrir la page de paiement. Veuillez réessayer.'],
]);

it('opens pricing from a localized scan pack without starting checkout', function (string $locale, string $button, string $link, int $width): void {
    $checkout = FakeGuestCheckout::install();
    openGuestResultWithScansUsed(2, $locale, $width, 720)
        ->assertSee($button)
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->click("section a:has-text(\"{$link}\")")
        ->assertPathIs(route('pricing', absolute: false))
        ->assertSee('Starter')
        ->assertNoJavaScriptErrors();

    expect($checkout->sessions)->toBeEmpty();
    $this->assertDatabaseMissing('snap_analytics_events', ['name' => SnapFunnelStage::UpgradeClicked->value]);
})->with([
    ['en-US', 'Get 15 scans for $1.99', 'View other pricing options', 1280],
    ['mn-MN', '1.99 ам.доллароор 15 эрх авах', 'Бусад багцын үнийг харах', 320],
    ['fr-FR', 'Obtenir 15 scans pour 1,99 $ US', 'Voir les autres tarifs', 320],
]);
