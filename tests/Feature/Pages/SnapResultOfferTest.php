<?php

declare(strict_types=1);

use App\Data\Billing\PhotoEntitlement;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestView;

function renderSnapResultOffer(string $locale, int $used = 1): TestView
{
    request()->headers->set('Accept-Language', $locale);

    view()->share('errors', new ViewErrorBag);

    return test()->view('components.snap-result.offer', [
        'allowance' => new PhotoEntitlement(enabled: true, limit: 2, used: $used, mode: 'trial'),
        'resultKey' => 'meal',
    ]);
}

it('offers the free scan alongside the localized one-time price and action', function (string $locale, string $free, string $price, string $action): void {
    renderSnapResultOffer($locale)->assertSeeInOrder([$free, $price, $action]);
})->with([
    ['en', 'Use my remaining free scan', 'US$1.99 — One-time payment', 'Get 15 scans for $1.99'],
    ['fr', 'Utiliser mon dernier scan gratuit', '1,99 $ US — Paiement unique', 'Obtenir 15 scans pour 1,99 $ US'],
    ['mn', 'Үлдсэн эрхээрээ үнэгүй шинжлүүлэх', 'Нэг удаагийн төлбөр — 1.99 ам.доллар', '1.99 ам.доллароор 15 эрх авах'],
]);

it('shows the localized exhausted balance after the second scan', function (string $locale, string $status): void {
    renderSnapResultOffer($locale, 2)->assertSee($status)->assertDontSeeHtml('href="'.route('snap-to-track').'"');
})->with([
    ['fr', 'Vos deux scans gratuits ont été utilisés.'],
    ['mn', 'Үнэгүй хоёр эрхээ ашиглаж дууслаа.'],
]);
