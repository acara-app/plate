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

it('puts the one-time price and purchase before the remaining free scan', function (string $locale, array $copy): void {
    renderSnapResultOffer($locale)
        ->assertSeeTextInOrder($copy)
        ->assertDontSee('0.13')
        ->assertDontSee('0,13');
})->with([
    'English' => ['en', [
        'Keep tracking your meals', '15 more meal scans for US$1.99',
        'One-time payment', 'No subscription or automatic renewal',
        'Get 15 scans for $1.99', 'Scan another meal', '1 free scan left', 'View other pricing options',
    ]],
    'French' => ['fr', [
        'Continuez à suivre vos repas', '15 scans de repas supplémentaires pour 1,99 $ US',
        'Paiement unique', 'Sans abonnement ni renouvellement automatique',
        'Obtenir 15 scans pour 1,99 $ US', 'Scanner un autre repas', 'Il vous reste 1 scan gratuit', 'Voir les autres tarifs',
    ]],
    'Mongolian' => ['mn', [
        'Хоолоо үргэлжлүүлэн бүртгээрэй', 'Дахин 15 зураг шинжлүүлэх эрх — 1.99 ам.доллар',
        'Нэг удаа төлнө', 'Захиалга үүсэхгүй, автоматаар сунгахгүй',
        '1.99 ам.доллароор 15 эрх авах', 'Өөр хоол шинжлүүлэх', 'Үнэгүй 1 эрх үлдлээ', 'Бусад багцын үнийг харах',
    ]],
]);

it('shows the localized exhausted balance after the second scan', function (string $locale, string $status): void {
    renderSnapResultOffer($locale, 2)->assertSee($status)->assertDontSeeHtml('href="'.route('snap-to-track').'"');
})->with([
    ['fr', 'Vos deux scans gratuits ont été utilisés.'],
    ['mn', 'Үнэгүй хоёр эрхээ ашиглаж дууслаа.'],
]);
