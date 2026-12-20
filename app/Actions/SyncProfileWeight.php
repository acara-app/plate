<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\MeasurementAssessment;
use App\Enums\WeightUnit;
use App\Models\HealthSyncSample;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\BodyMassIndex;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class SyncProfileWeight
{
    public function __construct(private AssessBodyMeasurements $assess = new AssessBodyMeasurements()) {}

    /** @param Closure(): HealthSyncSample $write */
    public function handle(User $user, ?WeightUnit $unit, ?float $confirmedKg, Closure $write): HealthSyncSample
    {
        return DB::transaction(function () use ($user, $unit, $confirmedKg, $write): HealthSyncSample {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $today = CarbonImmutable::today($user->resolveTimezone());
            $previous = $user->dailyWeight($today);
            $saved = $write();
            $latest = $user->dailyWeight($today);
            $changes = $unit instanceof WeightUnit ? ['weight_unit' => $unit] : [];

            if ($latest instanceof HealthSyncSample && ! $latest->isMobileSynced()
                && ($latest->id !== $previous?->id || $latest->value !== $previous->value)) {
                $kg = round($latest->value, 2);
                $this->validateWeight($user->profile()->first(), $kg, $confirmedKg);
                $changes['weight'] = $kg;
            }

            if ($changes !== []) {
                $profile = $user->profile()->updateOrCreate([], $changes);
                $user->setRelation('profile', $profile);
            }

            return $saved;
        });
    }

    private function validateWeight(?UserProfile $profile, float $kg, ?float $confirmedKg): void
    {
        if (! BodyMassIndex::isWeightInRange($kg)) {
            throw ValidationException::withMessages(['weight' => __('common.health_entries.trackers.weight_range')]);
        }

        if ($profile?->height === null || $confirmedKg === $kg) {
            return;
        }

        if ($this->assess->handle($kg, $profile->height, $profile) !== MeasurementAssessment::Plausible) {
            throw ValidationException::withMessages(['confirm_weight_kg' => (string) $kg]);
        }
    }
}
