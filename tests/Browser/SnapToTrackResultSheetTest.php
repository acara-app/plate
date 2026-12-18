<?php

declare(strict_types=1);

use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Data\Billing\PhotoEntitlement;
use App\Data\Billing\PhotoOffer;
use App\Models\AnalysisDraft;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Pest\Browser\Api\AwaitableWebpage;
use Tests\Helpers\FakeGuestCheckout;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

function openGuestResultWithScansUsed(int $used, string $locale = 'en'): AwaitableWebpage
{
    $starter = sellPhotoPlans();
    $allowance = test()->mock(ManagesPhotoAnalyses::class);
    $allowance->shouldReceive('enabled')->andReturn(true);
    $allowance->shouldReceive('entitlement')->andReturn(new PhotoEntitlement(
        enabled: true, limit: 2, used: $used, mode: 'trial', canUpgrade: true,
        offer: new PhotoOffer($starter->id, $starter->name, $starter->formatted_price),
    ));

    $token = Str::random(64);
    AnalysisDraft::factory()->create(['token_hash' => AnalysisDraft::hashToken($token)]);
    test()->withSession([
        'snap_to_track.result' => ['draft' => $token, 'request_id' => (string) Str::uuid()],
        'snap_to_track.analysis_guest_id' => (string) Str::uuid(),
    ]);
    session()->save();
    test()->withCookie(config()->string('session.cookie'), session()->getId());

    return visit(route('snap-to-track.result', absolute: false))->withLocale($locale)->resize(390, 844);
}

it('offers the pack beside the remaining free scan after ten seconds', function (): void {
    $checkout = FakeGuestCheckout::install();
    $checkout->failNextWith = 409;

    $paidButton = '[role="dialog"] button:has-text("Get 15 scans for $1.99")';
    $page = openGuestResultWithScansUsed(1);
    $page->script('window.snapEvents = []; window.umami = { track: (name, properties) => window.snapEvents.push({ name, ...properties }) };');

    $sheetEvents = "window.snapEvents.filter(event => event.placement === 'result_bar').map(event => [event.name, event.free_scans_used])";

    $page->assertMissing('[role="dialog"]')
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
        ->assertSeeIn('[role="dialog"] [role="alert"]', 'We could not open checkout just now. Please try again.')
        ->assertScript($sheetEvents, [['snap_to_track_offer_viewed', 1], ['snap_to_track_upgrade_click', 1]]);
    expect($checkout->sessions)->toHaveCount(1);

    $page->click('[role="dialog"] a:has-text("Use my remaining free scan")')
        ->assertPathIs(route('snap-to-track', absolute: false))
        ->assertNoJavaScriptErrors();
});

it('shows one scan pack impression and lets the guest save for free after both scans', function (): void {
    $page = openGuestResultWithScansUsed(2);
    $page->script('window.sheetViews = []; window.umami = { track: (name, data) => { if (name === "snap_to_track_offer_viewed" && data.placement === "result_bar") window.sheetViews.push(data) } };');

    $page->assertScript('window.sheetViews', [])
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
    $page = openGuestResultWithScansUsed(1);
    $page->assertVisible('#calorie-goal-heading')->wait(1);

    $save = "document.querySelector('#meal-result button')";
    $pack = "document.querySelector('[aria-labelledby=\"result-offer-heading\"] button')";
    $page->script("$save.scrollIntoView({ block: 'center', behavior: 'instant' })");

    $page->assertScript("$save.getBoundingClientRect().bottom <= innerHeight")
        ->wait(11)
        ->assertMissing('[role="dialog"]');

    $page->script("$pack.scrollIntoView({ block: 'center', behavior: 'instant' })");
    $page->assertScript("$pack.getBoundingClientRect().bottom <= innerHeight")
        ->wait(1)
        ->assertMissing('[role="dialog"]');

    $page->script('window.scrollTo(0, 0)');
    $page->assertVisible('[role="dialog"]')
        ->click('button[aria-label="Close"]')
        ->assertMissing('[role="dialog"]');

    $page->script("$save.scrollIntoView({ block: 'center', behavior: 'instant' })");
    $page->assertScript("$save.getBoundingClientRect().bottom <= innerHeight");
    $page->script('window.scrollTo(0, 0)');
    $page->assertScript('window.scrollY === 0')
        ->wait(1)
        ->assertMissing('[role="dialog"]')
        ->assertNoJavaScriptErrors();
});

it('fits the localized headline on a narrow phone and records exposure only on scroll', function (string $locale, string $headline): void {
    $page = openGuestResultWithScansUsed(1, $locale)->resize(320, 640);
    $page->assertSeeIn('#result-offer-heading', $headline);
    $page->script('window.views = []; window.umami = { track: (name, props) => { if (name === "snap_to_track_offer_viewed") window.views.push(props.placement) } };');
    $page->assertScript('window.views', []);
    $page->script('document.querySelector("#result-offer-heading").scrollIntoView({behavior:"instant"})');

    $page->assertScript('window.views', ['result'])
        ->assertScript('document.querySelector("#result-offer-heading").getBoundingClientRect().right <= innerWidth')
        ->assertScript('document.querySelector("#result-offer-heading").scrollWidth <= document.querySelector("#result-offer-heading").clientWidth')
        ->assertNoJavaScriptErrors();
})->with([
    ['en-US', '15 more meal scans'],
    ['mn-MN', 'Хоолны зургаа дахин 15 удаа шинжлүүлэх эрх'],
    ['fr-FR', '15 scans de repas supplémentaires'],
]);

it('opens pricing from a localized scan pack without starting checkout', function (string $locale, string $button, string $link, int $width): void {
    $checkout = FakeGuestCheckout::install();
    openGuestResultWithScansUsed(2, $locale)->resize($width, 720)
        ->assertSee($button)
        ->assertScript('document.documentElement.scrollWidth <= innerWidth')
        ->click("section a:has-text(\"{$link}\")")
        ->assertPathIs(route('pricing', absolute: false))
        ->assertSee('Starter')
        ->assertNoJavaScriptErrors();

    expect($checkout->sessions)->toBeEmpty();
})->with([
    ['en-US', 'Get 15 scans for $1.99', 'View other pricing options', 1280],
    ['mn-MN', '1.99 ам.доллароор 15 эрх авах', 'Бусад багцын үнийг харах', 320],
    ['fr-FR', 'Obtenir 15 scans pour 1,99 $ US', 'Voir les autres tarifs', 320],
]);
