<?php

declare(strict_types=1);

use App\Enums\PhotoPlan;
use Dom\Element;
use Dom\HTMLDocument;

it('lists free scans, the one-time pack and the monthly plans in order', function (): void {
    sellPhotoPlans();
    sellPhotoPlans(PhotoPlan::SnapPro);

    $response = $this->get(route('pricing'))
        ->assertSuccessful()
        ->assertSee('2 free scans in total')
        ->assertSeeTextInOrder(['Free scans', '15 scans', 'US$1.99', 'once', 'Get 15 scans for $1.99', 'Starter', 'US$2.99', 'Snap Pro', 'US$9.00']);

    $page = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $schema = collect($page->querySelectorAll('script[type="application/ld+json"]'))
        ->map(fn (Element $script): array => json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR))
        ->firstWhere('@type', 'SoftwareApplication');
    $offers = collect($schema['offers'])->pluck('url', 'name');

    expect($offers->get('Free scans'))->toBe(route('snap-to-track'))
        ->and($offers->get('15 scans'))->toBe(route('checkout.subscription', ['plan' => 'scan-pack']));

    foreach (['starter' => 'Starter', 'snap-pro' => 'Snap Pro'] as $slug => $name) {
        $url = route('checkout.subscription', ['plan' => $slug]);
        $link = $page->querySelector("section[aria-labelledby='plan-{$slug}'] a");

        expect($link->textContent)->toBe("Get {$name}");
        expect($link->getAttribute('href'))->toBe($url);
        expect($link->getAttribute('data-umami-event-plan'))->toBe($slug);
        expect($offers->get($name))->toBe($url);
    }
});

it('omits an unavailable plan from its checkout links and structured offers', function (array $attributes): void {
    sellPhotoPlans();
    sellPhotoPlans(PhotoPlan::SnapPro)->update($attributes);

    $this->get(route('pricing'))
        ->assertSuccessful()
        ->assertSeeText('Get Starter')->assertDontSeeText('Get Snap Pro')->assertDontSeeHtml('"name":"Snap Pro"');
})->with([
    'coming soon' => [['coming_soon' => true]],
    'off sale' => [['purchasable' => false]],
    'missing Stripe price' => [['stripe_price_id' => null]],
    'blank Stripe price' => [['stripe_price_id' => " \t "]],
    'incorrect monthly price' => [['price' => 7.99]],
    'incorrect lookup key' => [['stripe_lookup_key' => 'legacy-snap-pro']],
]);

it('is not found when all configured plans are coming soon', function (): void {
    sellPhotoPlans()->update(['coming_soon' => true]);

    $this->get(route('pricing'))->assertNotFound();
});

it('is not found when no plan is on sale', function (): void {
    disableBilling();

    $this->get(route('pricing'))->assertNotFound();
});
