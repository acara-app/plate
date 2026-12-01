<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Enums\PhotoPlan;
use App\Models\SubscriptionProduct;
use Illuminate\Database\Eloquent\Builder;

final class PhotoPlanCatalog
{
    private ?bool $selling = null;

    /** @var array<string, SubscriptionProduct|null> */
    private array $products = [];

    public function __construct(private readonly StripeBilling $stripe) {}

    public function isSelling(): bool
    {
        return $this->selling ??= $this->stripe->isConfigured() && $this->product() instanceof SubscriptionProduct;
    }

    /** @return list<PhotoPlan> */
    public function plansOnSale(): array
    {
        if (! $this->isSelling()) {
            return [];
        }

        return array_values(array_filter(
            PhotoPlan::cases(),
            fn (PhotoPlan $plan): bool => $this->product($plan->productName()) instanceof SubscriptionProduct,
        ));
    }

    public function product(?string $name = null): ?SubscriptionProduct
    {
        $key = $name ?? '';

        if (! array_key_exists($key, $this->products)) {
            $this->products[$key] = SubscriptionProduct::query()->where('purchasable', true)
                ->where('coming_soon', false)
                ->where(function (Builder $catalog): void {
                    foreach (PhotoPlan::cases() as $plan) {
                        $catalog->orWhere(fn (Builder $query): Builder => $query->where('name', $plan->productName())
                            ->where('price', $plan->monthlyPriceCents() / 100)->where('stripe_lookup_key', $plan->lookupKey()));
                    }
                })
                ->when($name !== null, fn (Builder $query): Builder => $query->where('name', $name))
                ->whereNotNull('stripe_price_id')
                ->orderBy('price')->orderBy('id')
                ->cursor()->first(fn (SubscriptionProduct $product): bool => filled($product->stripe_price_id));
        }

        return $this->products[$key];
    }
}
