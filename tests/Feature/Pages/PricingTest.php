<?php

declare(strict_types=1);

use App\Models\SubscriptionProduct;

it('lists the free scans and every plan on sale with its monthly price', function (): void {
    sellPhotoPlans();
    SubscriptionProduct::factory()->create([
        'name' => 'Snap Pro',
        'price' => 9.00,
        'stripe_price_id' => 'price_snap_pro',
        'stripe_lookup_key' => 'acara-plate-snap-pro-monthly-v1',
        'yearly_stripe_lookup_key' => null,
        'product_group' => 'subscription',
        'purchasable' => true,
        'coming_soon' => false,
    ]);

    $this->get(route('pricing'))
        ->assertSuccessful()
        ->assertSee('2 free scans in total')
        ->assertSeeInOrder(['Starter', 'US$2.99', 'Snap Pro', 'US$9.00'])
        ->assertSee(route('checkout.subscription'));
});

it('is not found when no plan is on sale', function (): void {
    disableBilling();

    $this->get(route('pricing'))->assertNotFound();
});
