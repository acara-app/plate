<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\HealthLogData;
use App\Enums\HealthEntrySource;
use App\Enums\HealthEntryType;
use App\Models\HealthSyncSample;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final readonly class RecordHealthSampleAction
{
    public function __construct(private SyncProfileWeight $syncProfileWeight = new SyncProfileWeight()) {}

    public function handle(HealthLogData $data, User $user, HealthEntrySource $source, ?float $confirmedKg = null): HealthSyncSample
    {
        $write = function () use ($data, $user, $source): HealthSyncSample {
            $samples = $data->toSampleArrays();

            throw_if($samples === [], InvalidArgumentException::class, 'No health samples to record.');

            $groupId = count($samples) > 1 ? (string) Str::uuid() : null;
            $measuredAt = ($data->measuredAt ?? now())->toImmutable()->utc();
            $primary = null;

            foreach ($samples as $sample) {
                $created = HealthSyncSample::query()->create([
                    'user_id' => $user->id,
                    'type_identifier' => $sample['type_identifier'],
                    'value' => $sample['value'],
                    'unit' => $sample['unit'],
                    'measured_at' => $measuredAt,
                    'entry_source' => $source,
                    'metadata' => empty($sample['metadata']) ? null : $sample['metadata'],
                    'notes' => $data->notes,
                    'group_id' => $groupId,
                ]);

                $primary ??= $created;
            }

            /** @var HealthSyncSample $primary */
            return $primary;
        };

        if ($source === HealthEntrySource::Web && $data->logType === HealthEntryType::Vitals && $data->weight !== null) {
            return $this->syncProfileWeight->handle($user, $data->weightUnit, $confirmedKg, $write);
        }

        return DB::transaction($write);
    }
}
