<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PhotoPlan;
use Carbon\CarbonInterface;
use Database\Factories\SubscriptionProductFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property-read int $id
 * @property-read string $name
 * @property-read float $price
 * @property-read string|null $description
 * @property-read bool $purchasable
 * @property-read bool $popular
 * @property-read string|null $stripe_price_id
 * @property-read string|null $stripe_lookup_key
 * @property-read string|null $billing_interval
 * @property-read string|null $product_group
 * @property-read float|null $yearly_price
 * @property-read string|null $yearly_stripe_price_id
 * @property-read string|null $yearly_stripe_lookup_key
 * @property-read array<int, string>|null $features
 * @property-read bool $coming_soon
 * @property-read CarbonInterface $created_at
 * @property-read CarbonInterface $updated_at
 */
#[Appends([
    'formatted_price',
    'formatted_yearly_price',
    'yearly_savings',
    'yearly_savings_percentage',
    'coming_soon',
])]
#[Unguarded]
final class SubscriptionProduct extends Model
{
    /** @use HasFactory<SubscriptionProductFactory> */
    use HasFactory;

    protected $attributes = ['purchasable' => true];

    public function getStripePriceId(string $interval = 'month'): ?string
    {
        return $interval === 'year' ? $this->yearly_stripe_price_id : $this->stripe_price_id;
    }

    public function getPriceForInterval(string $interval = 'month'): float
    {
        return $interval === 'year' ? ($this->yearly_price ?? $this->price * 12) : $this->price;
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'id' => 'integer',
            'name' => 'string',
            'price' => 'float',
            'description' => 'string',
            'popular' => 'boolean',
            'purchasable' => 'boolean',
            'stripe_price_id' => 'string',
            'stripe_lookup_key' => 'string',
            'billing_interval' => 'string',
            'product_group' => 'string',
            'yearly_price' => 'float',
            'yearly_stripe_price_id' => 'string',
            'yearly_stripe_lookup_key' => 'string',
            'features' => 'array',
            'coming_soon' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return Attribute<string, never> */
    protected function formattedPrice(): Attribute
    {
        return Attribute::get(fn (): string => (PhotoPlan::fromProductName($this->name) instanceof PhotoPlan ? 'US$' : '$').number_format($this->price, 2));
    }

    /** @return Attribute<string, never> */
    protected function formattedYearlyPrice(): Attribute
    {
        return Attribute::get(fn (): string => $this->yearly_price ? '$'.number_format($this->yearly_price, 2) : '$'.number_format($this->price * 12, 2));
    }

    /** @return Attribute<float, never> */
    protected function yearlySavings(): Attribute
    {
        return Attribute::get(function (): float {
            if (! $this->yearly_price) {
                return 0;
            }
            $monthlyTotal = $this->price * 12;

            return $monthlyTotal - $this->yearly_price;
        });
    }

    /** @return Attribute<int, never> */
    protected function yearlySavingsPercentage(): Attribute
    {
        return Attribute::get(function (): int {
            if (! $this->yearly_price) {
                return 0;
            }
            $monthlyTotal = $this->price * 12;

            return (int) round((($monthlyTotal - $this->yearly_price) / $monthlyTotal) * 100);
        });
    }

    /** @return Attribute<bool, never> */
    protected function comingSoon(): Attribute
    {
        return Attribute::get(fn (): bool => (bool) ($this->attributes['coming_soon'] ?? false));
    }
}
