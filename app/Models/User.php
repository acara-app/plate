<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\DeleteUser;
use App\Data\UserSettingsData;
use App\Enums\ChatPlatform;
use App\Enums\ConsentPurpose;
use App\Enums\EstimateValidationStatus;
use App\Enums\GlucoseUnit;
use App\Enums\HealthSyncType;
use App\Enums\MeasurementSystem;
use App\Enums\WeightUnit;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Laravel\Cashier\Billable;
use Laravel\Cashier\Subscription;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property-read int $id
 * @property-read string|null $google_id
 * @property-read string|null $apple_id
 * @property-read string $name
 * @property-read string $email
 * @property-read CarbonInterface|null $email_verified_at
 * @property-read string|null $password
 * @property-read string|null $remember_token
 * @property-read string|null $two_factor_secret
 * @property-read string|null $two_factor_recovery_codes
 * @property-read CarbonInterface|null $two_factor_confirmed_at
 * @property-read CarbonInterface $created_at
 * @property-read CarbonInterface $updated_at
 * @property-read bool|null $is_verified
 * @property-read string|null $locale
 * @property array<string, mixed>|null $settings
 * @property-read UserSettingsData $notification_settings
 * @property-read UserProfile|null $profile
 * @property-read Collection<int, MealPlan> $mealPlans
 * @property-read bool $is_onboarded
 * @property-read CarbonInterface|null $accepted_disclaimer_at
 * @property-read CarbonInterface|null $terms_accepted_at
 * @property-read CarbonInterface|null $privacy_accepted_at
 * @property-read string|null $consent_version
 * @property-read string|null $privacy_version
 * @property-read Collection<int, HealthDailyAggregate> $healthDailyAggregates
 * @property-read Collection<int, HealthSyncSample> $healthSyncSamples
 * @property-read bool $has_meal_plan
 */
#[Appends([
    'is_onboarded',
    'has_meal_plan',
])]
#[Hidden([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
#[Unguarded]
final class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /**
     * @use HasFactory<UserFactory>
     */
    use Billable, HasApiTokens, HasFactory, Notifiable, PasskeyAuthenticatable, Prunable, TwoFactorAuthenticatable;

    public function getAuthPassword(): string
    {
        return $this->password ?? '';
    }

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return $this->whereNull('email_verified_at')
            ->whereNull('stripe_id')
            ->where('created_at', '<=', now()->subDays(30));
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'id' => 'integer',
            'google_id' => 'string',
            'apple_id' => 'string',
            'name' => 'string',
            'email' => 'string',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'remember_token' => 'string',
            'two_factor_secret' => 'string',
            'two_factor_recovery_codes' => 'string',
            'two_factor_confirmed_at' => 'datetime',
            'is_verified' => 'boolean',
            'locale' => 'string',
            'accepted_disclaimer_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'consent_version' => 'string',
            'privacy_version' => 'string',
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<UserProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    /**
     * @return HasMany<MealPlan, $this>
     */
    public function mealPlans(): HasMany
    {
        return $this->hasMany(MealPlan::class)->latest();
    }

    /**
     * @return MorphMany<Conversation, $this>
     */
    public function conversations(): MorphMany
    {
        return $this->morphMany(Conversation::class, 'participant')->latest();
    }

    /**
     * @return LengthAwarePaginator<int, Conversation>
     */
    public function paginatedConversations(int $perPage = 15): LengthAwarePaginator
    {
        return $this->conversations()
            ->reorder()
            ->orderByRaw('pinned_at is null')
            ->latest('updated_at')
            ->paginate($perPage);
    }

    /**
     * @return HasMany<UserChatPlatformLink, $this>
     */
    public function chatPlatformLinks(): HasMany
    {
        return $this->hasMany(UserChatPlatformLink::class);
    }

    /**
     * @return HasOne<UserChatPlatformLink, $this>
     */
    public function activeChatPlatformLink(ChatPlatform $platform): HasOne
    {
        return $this->hasOne(UserChatPlatformLink::class)
            ->where('platform', $platform)
            ->where('is_active', true)
            ->latestOfMany();
    }

    /**
     * @return HasMany<MobileSyncDevice, $this>
     */
    public function mobileSyncDevices(): HasMany
    {
        // @codeCoverageIgnoreStart
        return $this->hasMany(MobileSyncDevice::class);
        // @codeCoverageIgnoreEnd
    }

    /**
     * @return HasMany<HealthSyncSample, $this>
     */
    public function healthSyncSamples(): HasMany
    {
        return $this->hasMany(HealthSyncSample::class);
    }

    /**
     * @return HasMany<HealthDailyAggregate, $this>
     */
    // @codeCoverageIgnoreStart
    public function healthDailyAggregates(): HasMany
    {
        return $this->hasMany(HealthDailyAggregate::class);
    }

    // @codeCoverageIgnoreEnd

    /**
     * @return HasMany<SleepSession, $this>
     */
    public function sleepSessions(): HasMany
    {
        // @codeCoverageIgnoreStart
        return $this->hasMany(SleepSession::class);
        // @codeCoverageIgnoreEnd
    }

    public function resolveTimezone(): string
    {
        // @codeCoverageIgnoreStart
        $tz = $this->getAttributeValue('timezone');

        return is_string($tz) && $tz !== '' ? $tz : 'UTC';
        // @codeCoverageIgnoreEnd
    }

    public function weightUnit(): WeightUnit
    {
        return $this->profile->weight_unit
            ?? ($this->profile?->measurement_system === MeasurementSystem::Metric ? WeightUnit::Kg : WeightUnit::Lb);
    }

    public function dailyWeight(CarbonInterface $day): ?HealthSyncSample
    {
        $weights = $this->healthSyncSamples()
            ->ofType(HealthSyncType::Weight)
            ->measuredWithinDay($day->copy()->startOfDay())
            ->latest('measured_at')
            ->latest('id')
            ->get();

        return $weights->first(static fn (HealthSyncSample $sample): bool => ! $sample->isMobileSynced())
            ?? $weights->first();
    }

    public function glucoseUnit(): GlucoseUnit
    {
        // @phpstan-ignore nullsafe.neverNull
        return $this->profile?->units_preference ?? GlucoseUnit::MmolL;
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscriptions()->get()->contains(fn (Subscription $subscription): bool => $subscription->valid()); // @phpstan-ignore-line
    }

    public function canUseApp(): bool
    {
        if ($this->hasVerifiedEmail()) {
            return true;
        }

        return $this->hasActiveSubscription();
    }

    public function activeSubscription(): ?Subscription
    {
        /** @var Subscription|null $subscription */
        $subscription = $this->subscriptions()->get()->first(fn (Subscription $subscription): bool => $subscription->valid()); // @phpstan-ignore-line

        return $subscription;
    }

    public function subscriptionDisplayName(?Subscription $subscription = null): ?string
    {
        $subscription ??= $this->activeSubscription();

        if (! $subscription instanceof Subscription) {
            return null;
        }

        return str($subscription->type)->title()->replace('-', ' ')->toString();
    }

    public function requiresConsent(): bool
    {
        return $this->accepted_disclaimer_at === null;
    }

    public function needsPrivacyPolicyNotice(): bool
    {
        $version = config()->string('acara.privacy_policy_version');

        return $this->privacy_version !== $version
            && $this->created_at->toDateString() <= $version;
    }

    /**
     * @return HasMany<Consent, $this>
     */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function latestConsent(ConsentPurpose $purpose): ?Consent
    {
        return $this->consents()->where('purpose', $purpose)->latest('id')->first();
    }

    public function consentDecision(ConsentPurpose $purpose): ?bool
    {
        return $this->latestConsent($purpose)?->granted;
    }

    public function hasConsentedTo(ConsentPurpose $purpose): bool
    {
        $consent = $this->latestConsent($purpose);

        return $consent?->granted === true && $consent->version === $purpose->version();
    }

    public function needsHealthDataConsent(): bool
    {
        return $this->consentDecision(ConsentPurpose::ProcessHealthData) === null;
    }

    public function shouldBeAskedToImproveFoodRecognition(): bool
    {
        return $this->consentDecision(ConsentPurpose::ImproveFoodRecognition) !== false
            && ! $this->hasConsentedTo(ConsentPurpose::ImproveFoodRecognition)
            && MealEstimate::query()
                ->where('user_id', $this->id)
                ->where('validation_status', EstimateValidationStatus::UserCorrected)
                ->exists();
    }

    public function needsBiometricsReview(): bool
    {
        return $this->profile->needs_re_onboarding ?? false;
    }

    public function wantsGlucoseMealInsights(): bool
    {
        return UserSettingsData::from($this->settings ?? [])->glucoseMealInsightsEnabled;
    }

    protected function pruning(): void
    {
        resolve(DeleteUser::class)->handle($this, notify: false);
    }

    /** @return Attribute<bool, never> */
    protected function isVerified(): Attribute
    {
        return Attribute::get(function (mixed $isVerified): bool {
            if (collect(config()->array('sponsors.admin_emails'))->contains($this->email)) {
                return true;
            }
            if ($this->hasActiveSubscription()) {
                return true;
            }

            return (bool) $isVerified;
        });
    }

    /** @return Attribute<bool, never> */
    protected function hasMealPlan(): Attribute
    {
        return Attribute::get(fn (): bool => $this->mealPlans()->exists());
    }

    /** @return Attribute<bool, never> */
    protected function isOnboarded(): Attribute
    {
        return Attribute::get(fn (): bool => $this->profile->onboarding_completed ?? false);
    }

    /** @return Attribute<UserSettingsData, never> */
    protected function notificationSettings(): Attribute
    {
        return Attribute::get(function (): UserSettingsData {
            // @codeCoverageIgnoreStart
            return UserSettingsData::from($this->settings ?? []);
            // @codeCoverageIgnoreEnd
        })->withoutObjectCaching();
    }
}
