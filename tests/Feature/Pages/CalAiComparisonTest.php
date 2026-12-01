<?php

declare(strict_types=1);

use App\Enums\PhotoPlan;

it('compares Snap to Track with Cal AI using only plans on sale', function (string $route, array $plans): void {
    foreach ($plans as $plan) {
        sellPhotoPlans($plan);
    }

    $response = $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('Cal AI')
        ->assertSee('2 free scans')
        ->assertSeeText('See pricing')
        ->assertSee(route('pricing'));

    foreach (PhotoPlan::cases() as $plan) {
        if (in_array($plan, $plans, true)) {
            $response->assertSeeText($plan->productName())->assertSeeText($plan->formattedMonthlyPrice());
        } else {
            $response->assertDontSee($plan->productName())->assertDontSee($plan->formattedMonthlyPrice());
        }
    }
})->with(['snap-to-track-vs-cal-ai', 'cal-ai-alternatives'])->with([
    'only Starter' => [[PhotoPlan::Starter]],
    'only Snap Pro' => [[PhotoPlan::SnapPro]],
    'both plans' => [[PhotoPlan::Starter, PhotoPlan::SnapPro]],
]);

it('keeps comparisons available without paid offers or a trial limit when billing is disabled', function (string $route): void {
    sellPhotoPlans();
    disableBilling();

    $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('Cal AI')
        ->assertDontSee('2 free scans')
        ->assertDontSee('Starter')
        ->assertDontSee('Snap Pro')
        ->assertDontSee(route('pricing'));
})->with(['snap-to-track-vs-cal-ai', 'cal-ai-alternatives']);
