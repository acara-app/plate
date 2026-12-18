<?php

declare(strict_types=1);

namespace App\Services\Billing;

use App\Data\Billing\SnapHeadlineArm;
use Carbon\CarbonImmutable;

final class SnapHeadlineExperiment
{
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

        return $start !== null && ! $start->isFuture() && now()->lt($start->addDays(self::ENROLLMENT_DAYS));
    }

    public static function assign(?string $guestId, float $calories): ?string
    {
        if (! self::enrolling() || blank($guestId) || ! is_finite($calories) || round($calories) < 1) {
            return null;
        }

        return hexdec(hash('sha256', 'snap-headline-v1:'.$guestId)[0]) < 8 ? 'A' : 'B';
    }

    public static function decision(SnapHeadlineArm $control, SnapHeadlineArm $personalized): string
    {
        $a = $control->viewers;
        $b = $personalized->viewers;
        if (min($a, $b) < self::MINIMUM_PER_ARM) {
            return 'inconclusive';
        }

        $pooled = ($control->checkouts + $personalized->checkouts) / ($a + $b);
        if (min($a, $b) * min($pooled, 1 - $pooled) < 10) {
            return 'inconclusive';
        }

        $difference = $personalized->checkouts / $b - $control->checkouts / $a;
        $standardError = sqrt($pooled * (1 - $pooled) * (1 / $a + 1 / $b));

        if (abs($difference) <= 1.96 * $standardError) {
            return 'inconclusive';
        }

        return $difference > 0 ? 'B' : 'A';
    }
}
