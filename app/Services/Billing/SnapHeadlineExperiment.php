<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Data\Billing\SnapHeadlineArm;
use App\Enums\SnapFunnelStage;
use App\Models\SnapJourney;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class SnapHeadlineExperiment
{
    public const string CONTROL = 'A';

    public const string PERSONALIZED = 'B';

    public const int ENROLLMENT_DAYS = 84;

    public const int FOLLOW_UP_DAYS = 7;

    public const int MINIMUM_PER_ARM = 2000;

    public static function startsAt(): ?CarbonImmutable
    {
        $date = config('acara.snap.headline_start');

        if (! is_string($date) || ! CarbonImmutable::hasFormat($date, 'Y-m-d')) {
            return null;
        }

        $start = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC');

        return $start?->toDateString() === $date ? $start : null;
    }

    public static function enrolling(): bool
    {
        $start = self::startsAt();

        return $start instanceof CarbonImmutable && ! $start->isFuture() && now()->lt($start->addDays(self::ENROLLMENT_DAYS));
    }

    public static function assign(?string $guestId, float $calories): ?string
    {
        if (blank($guestId) || ! is_finite($calories) || round($calories) < 1) {
            return null;
        }

        if (! self::enrolling()) {
            $end = self::startsAt()?->addDays(self::ENROLLMENT_DAYS);
            if ($end === null || $end->isFuture() || ! $end->addDays(self::FOLLOW_UP_DAYS)->isFuture()) {
                return null;
            }

            $alreadyExposed = SnapJourney::query()
                ->where('guest_hash', hash('sha256', $guestId))
                ->whereFuture('expires_at')
                ->whereHas('events', fn (Builder $query) => $query
                    ->where('name', SnapFunnelStage::HeadlineExposed->value)
                    ->where('created_at', '<', $end))
                ->exists();

            if (! $alreadyExposed) {
                return null;
            }
        }

        return hexdec(hash('sha256', 'snap-headline-v1:'.$guestId)[0]) < 8 ? self::CONTROL : self::PERSONALIZED;
    }

    public static function decision(SnapHeadlineArm $control, SnapHeadlineArm $personalized): string
    {
        $controlViewers = $control->viewers;
        $personalizedViewers = $personalized->viewers;
        $controlSample = $control->effectiveSample();
        $personalizedSample = $personalized->effectiveSample();
        if (min($controlSample, $personalizedSample) < self::MINIMUM_PER_ARM) {
            return 'inconclusive';
        }

        $pooled = ($control->checkouts + $personalized->checkouts) / ($controlViewers + $personalizedViewers);
        if (min($controlSample, $personalizedSample) * min($pooled, 1 - $pooled) < 10) {
            return 'inconclusive';
        }

        $difference = $personalized->checkouts / $personalizedViewers - $control->checkouts / $controlViewers;
        $standardError = sqrt($pooled * (1 - $pooled) * (1 / $controlSample + 1 / $personalizedSample));

        if (abs($difference) <= 1.96 * $standardError) {
            return 'inconclusive';
        }

        return $difference > 0 ? self::PERSONALIZED : self::CONTROL;
    }
}
