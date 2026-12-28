<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Billing\StripeBilling;
use Carbon\CarbonInterface;
use Database\Factories\PlanPurchaseFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property-read string $id
 * @property int|null $subscription_product_id
 * @property string|null $stripe_payment_intent_id
 * @property int|null $scan_trial_id
 * @property int|null $free_scans_used
 * @property bool|null $livemode
 * @property CarbonInterface|null $refunded_at
 * @property-read int $scans_count
 * @property string|null $stripe_price_id
 * @property string|null $snap_journey_id
 * @property string $guest_hash
 * @property string $placement
 * @property int $checkout_attempt
 * @property CarbonInterface|null $checkout_attempt_failed_at
 * @property string|null $stripe_checkout_session_id
 * @property string|null $checkout_url
 * @property CarbonInterface|null $checkout_expires_at
 * @property CarbonInterface|null $checkout_returned_at
 * @property string|null $stripe_customer_id
 * @property string|null $stripe_subscription_id
 * @property string|null $email
 * @property CarbonInterface|null $paid_at
 * @property CarbonInterface|null $cancelled_at
 * @property string|null $claim_token_hash
 * @property CarbonInterface|null $claim_token_expires_at
 * @property CarbonInterface|null $claim_link_sent_at
 * @property string|null $claim_conflict
 * @property int|null $user_id
 * @property CarbonInterface|null $claimed_at
 * @property string|null $claim_method
 * @property-read SubscriptionProduct|null $product
 * @property-read User|null $user
 * @property-read SnapJourney|null $journey
 * @property-read CarbonInterface $created_at
 * @property-read CarbonInterface $updated_at
 */
#[Unguarded]
final class PlanPurchase extends Model
{
    /** @use HasFactory<PlanPurchaseFactory> */
    use HasFactory;

    use HasUlids;
    use MassPrunable;

    public const string SCAN_PACK = '15 scans';

    public const string SCAN_PACK_LOOKUP_KEY = 'acara-plate-15-scans-usd-v1';

    public const int SCAN_PACK_CENTS = 199;

    public const int SCAN_PACK_SIZE = 15;

    public const int CLAIM_LINK_MINUTES = 60;

    public const int FAILED_CHECKOUT_SETTLE_MINUTES = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'checkout_attempt' => 1,
    ];

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByClaimToken(string $token): ?self
    {
        return self::query()->where('claim_token_hash', self::hashToken($token))->first();
    }

    public function issueClaimToken(): string
    {
        $token = Str::random(64);

        $this->forceFill([
            'claim_token_hash' => self::hashToken($token),
            'claim_token_expires_at' => now()->addMinutes(self::CLAIM_LINK_MINUTES),
        ])->save();

        return $token;
    }

    public function isScanPack(): bool
    {
        return $this->subscription_product_id === null;
    }

    public function productName(): string
    {
        return $this->product->name ?? self::SCAN_PACK;
    }

    /** @return HasMany<SnapPhotoRequest, $this> */
    public function scans(): HasMany
    {
        return $this->hasMany(SnapPhotoRequest::class, 'scan_pack_id');
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function isClaimed(): bool
    {
        return $this->claimed_at !== null;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function claimLinkExpired(): bool
    {
        return $this->claim_token_expires_at === null || $this->claim_token_expires_at->isPast();
    }

    public function canReopenCheckout(): bool
    {
        return ! $this->isPaid() && ! $this->isCancelled() && $this->checkout_url !== null
            && $this->checkout_expires_at?->isFuture() === true;
    }

    public function checkoutIdempotencyKey(): string
    {
        return "plan-purchase:{$this->id}:{$this->checkout_attempt}";
    }

    public function failedCheckoutAttemptHasSettled(): bool
    {
        return $this->checkout_attempt_failed_at?->isBefore(now()->subMinutes(self::FAILED_CHECKOUT_SETTLE_MINUTES)) === true;
    }

    public function isOpeningCheckout(): bool
    {
        return ! $this->isPaid() && ! $this->isCancelled() && $this->stripe_checkout_session_id === null
            && $this->created_at->isAfter(now()->subDay());
    }

    public function isAwaitingPayment(): bool
    {
        return $this->checkout_returned_at !== null && $this->canReopenCheckout();
    }

    public function buyerEmail(): ?string
    {
        return $this->user?->hasVerifiedEmail() === true ? Str::lower(mb_trim($this->user->email)) : null;
    }

    public function maskedEmail(): ?string
    {
        if ($this->email === null) {
            return null;
        }

        $name = Str::before($this->email, '@');

        return Str::substr($name, 0, 1).'•••@'.Str::after($this->email, '@');
    }

    public function hasGmailAddress(): bool
    {
        return Str::lower(Str::afterLast((string) $this->email, '@')) === 'gmail.com';
    }

    public function reference(): string
    {
        return Str::upper(Str::substr($this->id, -8));
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return $this->whereNull('paid_at')->where('created_at', '<', now()->subDays(7));
    }

    /**
     * @return BelongsTo<SubscriptionProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SubscriptionProduct::class, 'subscription_product_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<SnapJourney, $this>
     */
    public function journey(): BelongsTo
    {
        return $this->belongsTo(SnapJourney::class, 'snap_journey_id');
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'subscription_product_id' => 'integer',
            'checkout_attempt' => 'integer',
            'checkout_attempt_failed_at' => 'datetime',
            'user_id' => 'integer',
            'checkout_expires_at' => 'datetime',
            'checkout_returned_at' => 'datetime',
            'paid_at' => 'datetime',
            'livemode' => 'boolean',
            'scan_trial_id' => 'integer',
            'free_scans_used' => 'integer',
            'refunded_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'claim_token_expires_at' => 'datetime',
            'claim_link_sent_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function scanPacks(Builder $query): void
    {
        $query->whereNull('subscription_product_id')->where('livemode', StripeBilling::liveMode());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingClaimLink(Builder $query): void
    {
        $query->whereNotNull('paid_at')->whereNull('claimed_at')->whereNull('cancelled_at')->whereNull('claim_link_sent_at');
    }
}
