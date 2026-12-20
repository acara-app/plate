<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\HealthEntrySource;
use App\Enums\HealthSyncType;
use App\Enums\WeightUnit;
use App\Models\HealthSyncSample;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class RecordDailyWeight
{
    public function __construct(private SyncProfileWeight $syncProfileWeight) {}

    public function handle(User $user, CarbonImmutable $day, float $weight, WeightUnit $unit): HealthSyncSample
    {
        return DB::transaction(function () use ($user, $day, $weight, $unit): HealthSyncSample {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $sample = $user->dailyWeight($day);
            $value = round($unit->toKg($weight), 4);

            if (! $sample instanceof HealthSyncSample || $sample->isMobileSynced()) {
                $sample = $user->healthSyncSamples()->create([
                    'type_identifier' => HealthSyncType::Weight->value,
                    'unit' => HealthSyncType::Weight->unit(),
                    'value' => $value,
                    'entry_source' => HealthEntrySource::Web,
                    'measured_at' => $day->isToday() ? CarbonImmutable::now()->utc()->startOfSecond() : $day->midDay()->utc(),
                ]);
            } else {
                $sample->update(['value' => $value]);
            }

            $this->syncProfileWeight->handle($user, $sample->measured_at, $unit);

            return $sample;
        });
    }
}
