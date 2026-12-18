<?php

declare(strict_types=1);

use App\Data\Billing\PhotoEntitlement;
use App\Data\Billing\PhotoOffer;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestView;

function renderSnapResultOffer(string $locale, ?string $calories = null): TestView
{
    request()->headers->set('Accept-Language', $locale);

    return test()->view('components.snap-result.offer', [
        'allowance' => new PhotoEntitlement,
        'offer' => new PhotoOffer(7, 'Starter', '$2.99'),
        'resultKey' => 'meal',
        'calories' => $calories,
        'errors' => new ViewErrorBag,
    ]);
}

it('keeps the monthly price and checkout action with the translated meal headline', function (string $locale, string $headline, string $price, string $action): void {
    renderSnapResultOffer($locale, '850')->assertSeeInOrder([$headline, $price, $action]);
})->with([
    ['en', 'How does this 850-calorie meal fit into your day?', 'Starter · $2.99/month', 'Start tracking my meals'],
    ['fr', 'Comment intégrer ce repas de 850 calories à votre journée ?', 'Starter · $2.99/mois', 'Commencer à suivre mes repas'],
    ['mn', 'Энэ 850 ккал илчлэгтэй хоол таны өдрийн хэрэгцээнд хэр нийцэх вэ?', 'Starter · $2.99/сар', 'Хоолоо бүртгэж эхлэх'],
]);

it('uses the localized fallback when the calorie estimate is unavailable', function (string $locale, string $heading): void {
    renderSnapResultOffer($locale)->assertSee($heading);
})->with([
    ['fr', 'Découvrez si vous mangez équilibré au quotidien.'],
    ['mn', 'Өдөр бүр зөв хооллож байгаа эсэхээ мэдээрэй.'],
]);
