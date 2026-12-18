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

function openGuestResultWithScansUsed(int $used, ?string $guest = null, string $locale = 'en'): AwaitableWebpage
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
        'snap_to_track.analysis_guest_id' => $guest ?? (string) Str::uuid(),
    ]);
    session()->save();
    test()->withCookie(config()->string('session.cookie'), session()->getId());

    if ($guest !== null) {
        test()->withCookie('photo_guest', $guest);
    }

    return visit(route('snap-to-track.result', absolute: false))->withLocale($locale)->resize(390, 844);
}

it('starts checkout only when the guest confirms Starter in the first-scan sheet', function (): void {
    $checkout = FakeGuestCheckout::install();
    $checkout->failNextWith = 409;

    $free = 'input[name="snap-result-plan"][value="free"]';
    $paid = 'input[name="snap-result-plan"][value="paid"]';
    $paidButton = '[role="dialog"] button:has-text("Get Starter — $2.99/mo")';
    $page = openGuestResultWithScansUsed(1);
    $page->script('window.snapEvents = []; window.umami = { track: (name, properties) => window.snapEvents.push({ name, ...properties }) };');

    $sheetEvents = "window.snapEvents.filter(event => event.placement === 'result_bar').map(event => [event.name, event.free_scans_used])";

    $page->assertMissing('[role="dialog"]')
        ->assertScript($sheetEvents, [])
        ->wait(8)
        ->assertMissing('[role="dialog"]')
        ->wait(2)
        ->assertSeeIn('[role="dialog"]', 'Your meal is analyzed')
        ->assertSeeIn('#result-sheet-heading', 'Make tracking a daily habit.')
        ->assertChecked($free)
        ->assertVisible('Save this meal free')
        ->assertVisible('Use my remaining free scan')
        ->assertMissing($paidButton)
        ->assertScript($sheetEvents, [['snap_to_track_offer_viewed', 1]]);

    $page->keys($free, 'ArrowRight')
        ->assertChecked($paid)
        ->assertSeeIn('[role="dialog"]', 'No signup needed to pay.')
        ->assertMissing('Save this meal free')
        ->assertAttribute('a:has-text("Plan details")', 'href', route('checkout.subscription'));
    expect($checkout->sessions)->toBeEmpty();

    $page->click($paidButton)
        ->assertSeeIn('[role="dialog"] [role="alert"]', 'We could not open checkout just now. Please try again.')
        ->assertScript($sheetEvents, [['snap_to_track_offer_viewed', 1], ['snap_to_track_upgrade_click', 1]]);
    expect($checkout->sessions)->toHaveCount(1);

    $page->keys($paid, 'ArrowLeft')
        ->click('Use my remaining free scan')
        ->assertPathIs(route('snap-to-track', absolute: false))
        ->assertNoJavaScriptErrors();
});

it('shows one Starter impression and lets the guest save for free after both scans', function (): void {
    $page = openGuestResultWithScansUsed(2);
    $page->script('window.sheetViews = []; window.umami = { track: (name, data) => { if (name === "snap_to_track_offer_viewed" && data.placement === "result_bar") window.sheetViews.push(data) } };');

    $page->assertScript('window.sheetViews', [])
        ->wait(10)
        ->assertVisible('[role="dialog"]')
        ->assertSeeIn('[role="dialog"]', '2 free scans completed')
        ->assertSeeIn('#result-sheet-heading', 'Keep tracking your meals.')
        ->assertSeeIn('[role="dialog"]', 'Continue — $2.99/mo')
        ->assertSeeIn('[role="dialog"]', 'Monthly subscription · Cancel anytime')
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
    $starter = "document.querySelector('[aria-labelledby=\"result-offer-heading\"] button')";
    $page->script("$save.scrollIntoView({ block: 'center', behavior: 'instant' })");

    $page->assertScript("$save.getBoundingClientRect().bottom <= innerHeight")
        ->wait(11)
        ->assertMissing('[role="dialog"]');

    $page->script("$starter.scrollIntoView({ block: 'center', behavior: 'instant' })");
    $page->assertScript("$starter.getBoundingClientRect().bottom <= innerHeight")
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

it('fits the localized headline on a narrow phone and records exposure only on scroll', function (string $locale, string $arm, string $headline): void {
    config(['acara.snap.headline_start' => today()->subDay()->toDateString()]);
    $guest = $arm === 'A' ? '00000000-0000-4000-8000-000000000001' : '00000000-0000-4000-8000-000000000000';
    $page = openGuestResultWithScansUsed(1, $guest, $locale)->resize(320, 640);
    $page->assertSeeIn('#result-offer-heading', $headline);
    $page->script('window.views = []; window.umami = { track: (name, props) => { if (name === "snap_to_track_offer_viewed") window.views.push(props.headline_arm) } };');
    $page->assertScript('window.views', []);
    $page->script('document.querySelector("#result-offer-heading").scrollIntoView({behavior:"instant"})');

    $page->assertScript('window.views', [$arm])
        ->assertScript('document.querySelector("#result-offer-heading").getBoundingClientRect().right <= innerWidth')
        ->assertScript('document.querySelector("#result-offer-heading").scrollWidth <= document.querySelector("#result-offer-heading").clientWidth')
        ->assertNoJavaScriptErrors();
})->with([
    ['en-US', 'A', 'Know if you’re eating right every day.'],
    ['en-US', 'B', 'How does this 490-calorie meal fit into your day?'],
    ['mn-MN', 'A', 'Өдөр бүр зөв хооллож байгаа эсэхээ мэдээрэй.'],
    ['mn-MN', 'B', 'Энэ 490 ккал илчлэгтэй хоол таны өдрийн хэрэгцээнд хэр нийцэх вэ?'],
    ['fr-FR', 'A', 'Découvrez si vous mangez équilibré au quotidien.'],
    ['fr-FR', 'B', 'Comment intégrer ce repas de 490 calories à votre journée ?'],
]);
