<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Actions\Billing\EnforceAiUsageLimit;
use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Contracts\Billing\ResolvesUserTier;
use App\Data\Billing\PhotoAnalysisContext;
use App\Data\Billing\PhotoEntitlement;
use App\Data\Billing\PhotoModel;
use App\Data\Billing\PhotoOffer;
use App\Data\FoodAnalysisData;
use App\Exceptions\Billing\PhotoLimitExceeded;
use App\Models\AiUsage;
use App\Models\PlanPurchase;
use App\Models\SnapAnalyticsEvent;
use App\Models\SnapPhotoAccount;
use App\Models\SnapPhotoPeriod;
use App\Models\SnapPhotoRequest;
use App\Models\SubscriptionProduct;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final readonly class MeteredPhotoAnalyses implements ManagesPhotoAnalyses
{
    private const int HOLD_MINUTES = 3;

    private const int RETRY_AFTER_SECONDS = 5;

    public function __construct(private PhotoPlanCatalog $catalog) {}

    public function enabled(): bool
    {
        return $this->catalog->isSelling();
    }

    public function isPaying(User $user): bool
    {
        return resolve(ResolvesUserTier::class)->resolve($user)->isPaying();
    }

    public function entitlement(?User $user, ?string $guestId = null): PhotoEntitlement
    {
        if ($user instanceof User && $this->isPaying($user)) {
            return new PhotoEntitlement(mode: 'premium');
        }

        if (! $this->enabled()) {
            return new PhotoEntitlement;
        }

        if (! $user instanceof User && $guestId !== null && ! SnapPhotoAccount::query()->whereKey("guest:{$guestId}")->exists()) {
            return $this->meteredEntitlement(config()->integer('acara.snap.free_trial_scans', 2), 0, null, 'trial');
        }

        return DB::transaction(function () use ($user, $guestId): PhotoEntitlement {
            $subject = $this->subject($user, $guestId);

            return $this->allowance($this->period($subject), $user);
        }, 3);
    }

    public function analyze(PhotoAnalysisContext $context, Closure $analyze): FoodAnalysisData
    {
        if ($context->user instanceof User && (! $this->enabled() || $this->isPaying($context->user))) {
            return $this->analyzeForMember($context->user, $context, $analyze);
        }

        if (! $this->enabled()) {
            return $analyze(PhotoModel::standard());
        }

        $attempt = (string) Str::uuid();
        $mode = 'trial';

        try {
            $reservation = DB::transaction(function () use ($context, $attempt, &$mode): SnapPhotoRequest {
                $subject = $this->subject($context->user, $context->guestId);
                $period = $this->period($subject);
                $identities = [$subject];
                if ($context->guestId !== null && SnapPhotoAccount::query()->whereKey("guest:{$context->guestId}")->where('owner', $subject)->exists()) {
                    $identities[] = "guest:{$context->guestId}";
                }

                $existing = SnapPhotoRequest::query()->whereIn('subject', $identities)->where('request_key', $context->requestId)->first();
                $replay = $this->replay($existing, $context);

                if ($replay instanceof SnapPhotoRequest) {
                    return $replay;
                }

                $allowance = $this->allowance($period, $context->user, true, $packId);
                $mode = $allowance->mode;
                throw_if($allowance->exhausted(), PhotoLimitExceeded::class, $allowance);

                return $this->reserve($existing, $subject, $packId === null ? $period->id : null, $context, $attempt, $packId);
            }, 3);
        } catch (PhotoLimitExceeded $photoLimitExceeded) {
            $this->record('limit:'.hash('sha256', ($context->user->id ?? $context->guestId).':'.$photoLimitExceeded->entitlement->resetsAt), 'snap_to_track_limit_hit', ['mode' => $photoLimitExceeded->entitlement->mode]);
            throw $photoLimitExceeded;
        }

        if ($reservation->status === 'succeeded') {
            return $this->storedResult($reservation);
        }

        $previousGroup = Context::get('photo_usage_group');
        Context::add('photo_usage_group', "scan:{$reservation->id}");
        try {
            $result = $analyze(PhotoModel::standard());
            if ($result->items->count() === 0) {
                $this->pendingReservation($reservation, $attempt)->update(['status' => 'failed']);

                return $result;
            }

            $updated = $this->pendingReservation($reservation, $attempt)->update([
                'status' => 'succeeded', 'result' => Crypt::encryptString($result->toJson()),
            ]);
            throw_if($updated !== 1, RuntimeException::class, 'The analysis reservation expired. Please retry.');

            $cost = (float) AiUsage::query()->where('usage_group', "scan:{$reservation->id}")->sum('cost');
            if ($cost > $this->costAlertThreshold()) {
                Log::warning('snap_scan_cost_exceeded', ['mode' => $mode, 'cost_usd' => $cost]);
            }

            $this->record("scan:{$reservation->id}", 'snap_to_track_scan_completed', ['mode' => $mode, 'source' => $context->source]);

            return $result;
        } catch (Throwable $throwable) {
            $this->pendingReservation($reservation, $attempt)->update(['status' => 'failed', 'result' => null]);
            throw $throwable;
        } finally {
            $previousGroup === null ? Context::forget('photo_usage_group') : Context::add('photo_usage_group', $previousGroup);
        }
    }

    public function attachTrial(User $user, int $periodId): ?int
    {
        $trial = SnapPhotoPeriod::query()->find($periodId);
        if (! $trial instanceof SnapPhotoPeriod) {
            return null;
        }

        if (! str_starts_with($trial->subject, 'guest:')) {
            return $trial->subject === "user:{$user->id}" ? $trial->id : null;
        }

        $subject = $this->subject($user, Str::after($trial->subject, 'guest:'));
        if (! SnapPhotoAccount::query()->whereKey($trial->subject)->where('owner', $subject)->exists()) {
            return null;
        }

        return $this->period($subject)->id;
    }

    /** @param Closure(PhotoModel): FoodAnalysisData $analyze */
    private function analyzeForMember(User $user, PhotoAnalysisContext $context, Closure $analyze): FoodAnalysisData
    {
        $attempt = (string) Str::uuid();

        $reservation = DB::transaction(function () use ($user, $context, $attempt): SnapPhotoRequest {
            $subject = $this->subject($user, null);
            $existing = SnapPhotoRequest::query()->where('subject', $subject)->where('request_key', $context->requestId)->first();
            $replay = $this->replay($existing, $context);

            if ($replay instanceof SnapPhotoRequest) {
                return $replay;
            }

            resolve(EnforceAiUsageLimit::class)->handle($user);

            return $this->reserve($existing, $subject, null, $context, $attempt);
        }, 3);

        if ($reservation->status === 'succeeded') {
            return $this->storedResult($reservation);
        }

        try {
            $result = $analyze(PhotoModel::standard());
            $this->attemptReservation($reservation, $attempt)->update([
                'status' => 'succeeded', 'result' => Crypt::encryptString($result->toJson()),
            ]);

            return $result;
        } catch (Throwable $throwable) {
            $this->attemptReservation($reservation, $attempt)->update(['status' => 'failed', 'result' => null]);

            throw $throwable;
        }
    }

    private function replay(?SnapPhotoRequest $existing, PhotoAnalysisContext $context): ?SnapPhotoRequest
    {
        if (! $existing instanceof SnapPhotoRequest) {
            return null;
        }

        abort_unless(hash_equals($existing->fingerprint, $context->fingerprint), 409, 'This request ID belongs to a different photo.');

        if ($existing->status === 'succeeded') {
            abort_if($existing->result === null || $existing->created_at->addDay()->isPast(), 409, 'This result has expired. Please start a new scan.');

            return $existing;
        }

        abort_if($existing->status === 'pending' && $existing->expires_at->isFuture(), 409, 'This photo is still being analyzed.', ['Retry-After' => (string) self::RETRY_AFTER_SECONDS]);

        return null;
    }

    private function reserve(?SnapPhotoRequest $existing, string $subject, ?int $periodId, PhotoAnalysisContext $context, string $attempt, ?string $packId = null): SnapPhotoRequest
    {
        $reservation = $existing ?? new SnapPhotoRequest;
        $reservation->fill([
            'period_id' => $periodId, 'scan_pack_id' => $packId, 'subject' => $subject, 'request_key' => $context->requestId,
            'fingerprint' => $context->fingerprint, 'guest_id' => $context->guestId,
            'status' => 'pending', 'source' => $context->source, 'result' => null,
            'attempt' => $attempt, 'created_at' => now('UTC'), 'expires_at' => now('UTC')->addMinutes(self::HOLD_MINUTES),
        ])->save();

        return $reservation;
    }

    private function storedResult(SnapPhotoRequest $reservation): FoodAnalysisData
    {
        return FoodAnalysisData::from(json_decode($reservation->result ?? '', true, flags: JSON_THROW_ON_ERROR));
    }

    /** @return Builder<SnapPhotoRequest> */
    private function attemptReservation(SnapPhotoRequest $reservation, string $attempt): Builder
    {
        return SnapPhotoRequest::query()->whereKey($reservation->id)->where('attempt', $attempt)->where('status', 'pending');
    }

    /** @return Builder<SnapPhotoRequest> */
    private function pendingReservation(SnapPhotoRequest $reservation, string $attempt): Builder
    {
        return $this->attemptReservation($reservation, $attempt)->where('expires_at', '>', now('UTC'));
    }

    private function subject(?User $user, ?string $guestId): string
    {
        abort_if(! $user instanceof User && $guestId === null, 422, 'A browser session or account is required.');
        $guestSubject = $guestId === null ? null : "guest:{$guestId}";
        $userSubject = $user instanceof User ? "user:{$user->id}" : null;
        $subjects = array_filter([$guestSubject, $userSubject]);
        sort($subjects);
        foreach ($subjects as $subject) {
            SnapPhotoAccount::query()->insertOrIgnore(['subject' => $subject]);
        }

        $accounts = SnapPhotoAccount::query()->whereKey($subjects)->orderBy('subject')->lockForUpdate()->get()->keyBy('subject');
        $owner = $guestSubject === null ? null : $accounts->get($guestSubject)?->owner;
        if ($userSubject !== null && $guestSubject !== null && $owner === null) {
            SnapPhotoAccount::query()->whereKey($guestSubject)->update(['owner' => $userSubject]);
            $guestPeriod = $this->period($guestSubject);
            $userPeriod = $this->period($userSubject);
            SnapPhotoRequest::query()->where('period_id', $guestPeriod->id)->update(['period_id' => $userPeriod->id]);
            $owner = $userSubject;
        }

        $subject = $userSubject ?? $owner ?? $guestSubject;
        if (! $accounts->has($subject)) {
            SnapPhotoAccount::query()->whereKey($subject)->lockForUpdate()->first();
        }

        return $subject;
    }

    private function period(string $subject): SnapPhotoPeriod
    {
        $start = CarbonImmutable::create(2000, 1, 1, 0, 0, 0, 'UTC');
        SnapPhotoPeriod::query()->insertOrIgnore([
            'subject' => $subject, 'starts_at' => $start, 'ends_at' => null, 'mode' => 'trial',
            'allowance' => config()->integer('acara.snap.free_trial_scans', 2),
        ]);

        return SnapPhotoPeriod::query()->where('subject', $subject)->where('starts_at', $start)->where('mode', 'trial')->lockForUpdate()->sole();
    }

    private function allowance(SnapPhotoPeriod $period, ?User $user, bool $reserving = false, ?string &$packId = null): PhotoEntitlement
    {
        $counted = static function (Builder $query) use ($reserving): void {
            $query->where('status', 'succeeded');
            if ($reserving) {
                $query->orWhere(fn (Builder $pending): Builder => $pending->where('status', 'pending')->where('expires_at', '>', now('UTC')));
            }
        };

        $trialUsed = SnapPhotoRequest::query()->where('period_id', $period->id)->where($counted)->count();
        if (str_starts_with($period->subject, 'user:')) {
            $packs = PlanPurchase::query()->scanPacks()->where('user_id', Str::after($period->subject, 'user:'))
                ->whereNotNull('paid_at')->whereNotNull('claimed_at')
                ->select(['id', 'cancelled_at', 'scan_trial_id'])->withCount(['scans' => $counted])->oldest('id')->get();

            if ($packs->isNotEmpty()) {
                $freeLeft = $packs->first()->scan_trial_id === $period->id ? max(0, $period->allowance - $trialUsed) : 0;
                $limit = $freeLeft;
                $used = 0;
                foreach ($packs as $pack) {
                    if ($pack->isCancelled()) {
                        continue;
                    }

                    $limit += PlanPurchase::SCAN_PACK_SIZE;
                    $used += $pack->scans_count;
                    if ($freeLeft === 0 && $pack->scans_count < PlanPurchase::SCAN_PACK_SIZE) {
                        $packId ??= $pack->id;
                    }
                }

                if (! $user instanceof User && $limit - $used > $freeLeft) {
                    $packId = null;

                    return new PhotoEntitlement(enabled: true, limit: $period->allowance, used: $period->allowance - $freeLeft, mode: 'linked');
                }

                if ($freeLeft > 0 && $limit - $used === $freeLeft) {
                    return $this->meteredEntitlement($period->allowance, $trialUsed, null, 'trial', $period->id);
                }

                return $this->meteredEntitlement($limit, $used, null, 'pack', $period->id, $period->allowance - $freeLeft);
            }
        }

        return $this->meteredEntitlement($period->allowance, $trialUsed, $period->ends_at?->toIso8601String(), $period->mode, $period->id);
    }

    private function meteredEntitlement(int $limit, int $used, ?string $resetsAt, string $mode, ?int $trialId = null, ?int $trialUsed = null): PhotoEntitlement
    {
        $product = $this->catalog->product();
        $offer = $product instanceof SubscriptionProduct ? new PhotoOffer($product->id, $product->name, $product->formatted_price) : null;

        return new PhotoEntitlement(true, $limit, $used, $resetsAt, $mode, $offer instanceof PhotoOffer, $offer, trialId: $trialId, trialUsed: $trialUsed);
    }

    private function costAlertThreshold(): float
    {
        $threshold = config('acara.snap.cost_alert_usd', 0.03);

        return is_numeric($threshold) ? (float) $threshold : 0.03;
    }

    /** @param array<string, string> $properties */
    private function record(string $key, string $name, array $properties): void
    {
        SnapAnalyticsEvent::query()->insertOrIgnore([
            'event_key' => $key, 'name' => $name, 'properties' => json_encode($properties, JSON_THROW_ON_ERROR), 'created_at' => now('UTC'),
        ]);
    }
}
