<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\HealthSyncSample;
use App\Models\User;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class DailyWeightData extends Data
{
    public function __construct(
        public ?float $kg,
        public bool $synced,
        public bool $logged,
    ) {}

    public static function forDay(User $user, CarbonImmutable $day): self
    {
        $sample = $user->dailyWeight($day);

        return new self(
            kg: $sample->value ?? ($day->isToday() ? $user->profile?->weight : null),
            synced: $sample?->isMobileSynced() ?? false,
            logged: $sample instanceof HealthSyncSample,
        );
    }
}
