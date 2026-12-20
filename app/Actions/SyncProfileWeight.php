<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\WeightUnit;
use App\Models\HealthSyncSample;
use App\Models\User;
use Carbon\CarbonInterface;

final readonly class SyncProfileWeight
{
    public function handle(User $user, CarbonInterface $measuredAt, ?WeightUnit $unit): void
    {
        $day = $measuredAt->toImmutable()->setTimezone($user->resolveTimezone());
        $changes = $unit instanceof WeightUnit ? ['weight_unit' => $unit] : [];

        if ($day->isToday()) {
            $latest = $user->dailyWeight($day);
            if ($latest instanceof HealthSyncSample && ! $latest->isMobileSynced() && $latest->measured_at->timestamp === $measuredAt->timestamp) {
                $changes['weight'] = round($latest->value, 2);
            }
        }

        if ($changes !== []) {
            $profile = $user->profile()->updateOrCreate([], $changes);
            $user->setRelation('profile', $profile);
        }
    }
}
