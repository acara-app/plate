<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Actions\AggregateHealthDailySamplesAction;
use App\Actions\DispatchAggregateUserUtcDatesAction;
use App\Actions\RecordDailyCheckInAction;
use App\Actions\RecordHealthSampleAction;
use App\Actions\RecordWaterIntakeAction;
use App\Ai\Attributes\AiToolSensitivity;
use App\Data\HealthLogData;
use App\Enums\DataSensitivity;
use App\Enums\GlucoseReadingType;
use App\Enums\GlucoseUnit;
use App\Enums\HealthEntrySource;
use App\Enums\HealthEntryType;
use App\Enums\InsulinType;
use App\Enums\SleepQuality;
use App\Enums\StressLevel;
use App\Enums\WeightUnit;
use App\Models\User;
use App\Services\BodyMassIndex;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use InvalidArgumentException;
use Laravel\Ai\Approvals\Approval;
use Laravel\Ai\Concerns\InteractsWithApprovals;
use Laravel\Ai\Contracts\Approvable;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Throwable;

#[AiToolSensitivity(DataSensitivity::Sensitive)]
final class LogHealthEntry implements Approvable, Tool
{
    use InteractsWithApprovals;

    /**
     * @var list<string>
     */
    private const array APPROVAL_CHANNELS = ['web', 'telegram', 'mobile'];

    public function __construct(
        private readonly AggregateHealthDailySamplesAction $aggregateHealthDailySamplesAction,
        private readonly RecordHealthSampleAction $recordHealthSampleAction,
        private readonly RecordDailyCheckInAction $recordDailyCheckInAction,
        private readonly DispatchAggregateUserUtcDatesAction $dispatchAggregateUserUtcDatesAction,
    ) {}

    public function name(): string
    {
        return 'log_health_entry';
    }

    public function description(): string
    {
        return 'Log a health entry for the current user. Use this when the user reports a health measurement like food intake, water intake, sleep, stress, glucose reading, weight, blood pressure, insulin dose, medication, or exercise. Extract the relevant data from the user message and call this tool to save it. When logging a meal from analyze_photo, use its returned totals and any corrections the user confirmed. For food described only in text, estimate calories and macronutrients (carbs, protein, fat). Log plain water as a water entry with water_ml, never as food. Log how the user slept and how stressed they feel as a check_in entry with only the answers they gave; it updates that day’s check-in. Last night’s sleep belongs to today’s check-in, so leave measured_at empty unless the user means another day.';
    }

    public function handle(Request $request): string
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return (string) json_encode([
                'error' => 'User not authenticated',
            ]);
        }

        $healthData = $this->healthData($request);

        if ($this->requiresGlucoseUnitClarification($healthData)) {
            return (string) json_encode([
                'error' => 'I need the glucose unit to log this accurately.',
                'requires_clarification' => true,
                'field' => 'glucose_unit',
                'message' => 'Your glucose value looks like mmol/L. Please confirm whether it is mg/dL or mmol/L.',
                'allowed_values' => ['mg/dL', 'mmol/L'],
            ]);
        }

        if ($this->requiresWeightUnitClarification($healthData, $user)) {
            return (string) json_encode([
                'error' => 'I need the weight unit to log this accurately.',
                'requires_clarification' => true,
                'field' => 'weight_unit',
                'message' => sprintf('Just checking the units: is that %s kg or %s lb?', $healthData->weight, $healthData->weight),
                'allowed_values' => ['kg', 'lb'],
            ]);
        }

        if ($this->requiresFoodEstimate($healthData)) {
            return (string) json_encode([
                'error' => 'Estimate the nutrition for this food before logging.',
                'requires_estimate' => true,
                'field' => 'calories',
                'message' => 'Food entries must include your best estimate of calories (and carbs, protein, and fat when relevant). Estimate from the food described — do not ask the user for exact numbers — then call log_health_entry again.',
            ]);
        }

        if ($this->requiresWaterAmount($healthData)) {
            return (string) json_encode([
                'error' => 'I need how much water the user drank to log this.',
                'requires_clarification' => true,
                'field' => 'water_ml',
                'message' => sprintf('Water entries need water_ml between 1 and %d ml. Estimate it from what the user said (a glass ≈ 250 ml), ask the user only if it is unclear, then call log_health_entry again.', RecordWaterIntakeAction::MAX_AMOUNT_ML),
            ]);
        }

        if ($this->requiresCheckInAnswer($healthData)) {
            return (string) json_encode([
                'error' => 'I need how the user slept or how stressed they feel to log this check-in.',
                'requires_clarification' => true,
                'field' => 'sleep_hours',
                'message' => sprintf('Check-in entries need at least one of sleep_hours (0 to %d), sleep_quality (1 to 3) or stress_level (1 to 3). Ask the user only if it is unclear, then call log_health_entry again.', RecordDailyCheckInAction::MAX_SLEEP_HOURS),
            ]);
        }

        if ($healthData->logType === HealthEntryType::CheckIn) {
            return $this->logCheckIn($user, $healthData);
        }

        try {
            $sample = $this->recordHealthSampleAction->handle($healthData, $user, HealthEntrySource::Chat);
        } catch (InvalidArgumentException $invalidArgumentException) {
            return (string) json_encode([
                'error' => $invalidArgumentException->getMessage(),
                'hint' => 'Ask the user for specific values (e.g. glucose reading, weight, blood pressure) before logging.',
            ]);
        }

        $measuredAt = $healthData->measuredAt ?? CarbonImmutable::now('UTC');
        $utcDate = $measuredAt->setTimezone('UTC')->startOfDay();
        $this->aggregateHealthDailySamplesAction->handle($user, $utcDate);

        return (string) json_encode([
            'success' => true,
            'message' => $healthData->formatForDisplay(),
            'entry_id' => $sample->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'log_type' => $schema->string()->required()
                ->enum(HealthEntryType::class)
                ->description('Type of health entry to log.'),
            'summary' => $schema->string()->required()->nullable()
                ->description('A short, natural one-line summary of this entry shown to the user to confirm before saving, e.g. "4 eggs (~310 kcal) this evening". Include your best estimate of the key values and the time of day.'),
            'glucose_value' => $schema->number()->required()->nullable()
                ->description('Glucose reading value in mg/dL. Convert mmol/L to mg/dL (x 18.018).'),
            'glucose_unit' => $schema->string()->required()->nullable()
                ->enum(GlucoseUnit::class)
                ->description('Unit for glucose_value. Required for mmol/L values to ensure accurate logging.'),
            'glucose_reading_type' => $schema->string()->required()->nullable()
                ->enum(GlucoseReadingType::class)
                ->description('When the glucose was measured.'),
            'carbs_grams' => $schema->number()->required()->nullable()
                ->description('Carbohydrate intake in grams (can be decimal like 12.5).'),
            'protein_grams' => $schema->number()->required()->nullable()
                ->description('Protein intake in grams (can be decimal like 12.5).'),
            'fat_grams' => $schema->number()->required()->nullable()
                ->description('Fat intake in grams (can be decimal like 12.5).'),
            'calories' => $schema->integer()->required()->nullable()
                ->description('Total calories. Use the confirmed meal analysis when available. For food described only in text, estimate calories (e.g. two pancakes ≈ 175 kcal).'),
            'notes' => $schema->string()->required()->nullable()
                ->description('Food name or additional notes.'),
            'water_ml' => $schema->integer()->required()->nullable()
                ->description(sprintf('Plain water the user drank, in millilitres (1–%d), for water entries. Convert other units yourself: a glass or cup ≈ 250 ml, 1 fl oz ≈ 30 ml, 1 L = 1000 ml, and grams of water equal millilitres. Drinks with calories, like milk, juice, or soda, are food entries.', RecordWaterIntakeAction::MAX_AMOUNT_ML)),
            'sleep_hours' => $schema->number()->required()->nullable()
                ->description(sprintf('Hours the user slept last night, for check_in entries (0–%d, e.g. 7.5). Leave empty when they did not say.', RecordDailyCheckInAction::MAX_SLEEP_HOURS)),
            'sleep_quality' => $schema->integer()->required()->nullable()
                ->description('How well the user slept last night, for check_in entries: 1 = poor, 2 = fair, 3 = good. Leave empty when they did not say.'),
            'stress_level' => $schema->integer()->required()->nullable()
                ->description('How stressed the user feels, for check_in entries: 1 = calm, 2 = moderate, 3 = high. Leave empty when they did not say.'),
            'insulin_units' => $schema->number()->required()->nullable()
                ->description('Insulin dose in units.'),
            'insulin_type' => $schema->string()->required()->nullable()
                ->enum(InsulinType::class)
                ->description('Type of insulin administered.'),
            'medication_name' => $schema->string()->required()->nullable()
                ->description('Name of the medication taken.'),
            'medication_dosage' => $schema->string()->required()->nullable()
                ->description('Dosage of the medication (e.g., "500mg").'),
            'weight' => $schema->number()->required()->nullable()
                ->description('Body weight exactly as the user stated it. Do not convert it yourself; set weight_unit instead.'),
            'weight_unit' => $schema->string()->required()->nullable()
                ->enum(WeightUnit::class)
                ->description('Unit of the weight value: "lb" for pounds or "kg" for kilograms. Leave empty if the user did not say; the tool asks when it is unclear.'),
            'bp_systolic' => $schema->integer()->required()->nullable()
                ->description('Systolic blood pressure reading.'),
            'bp_diastolic' => $schema->integer()->required()->nullable()
                ->description('Diastolic blood pressure reading.'),
            'exercise_type' => $schema->string()->required()->nullable()
                ->description('Type of exercise performed (e.g., "walking", "running").'),
            'exercise_duration_minutes' => $schema->integer()->required()->nullable()
                ->description('Duration of exercise in minutes.'),
            'measured_at' => $schema->string()->required()->nullable()
                ->description('When the measurement was taken in ISO 8601 format. Only set if the user specifies a time. Leave empty for current time.'),
        ];
    }

    protected function needsApproval(Request $request): Approval|bool
    {
        if (! in_array(Context::get('chat.channel'), self::APPROVAL_CHANNELS, true)) {
            return false;
        }

        try {
            $healthData = $this->healthData($request);

            $user = Auth::user();

            if ($this->requiresGlucoseUnitClarification($healthData)
                || ($user instanceof User && $this->requiresWeightUnitClarification($healthData, $user))
                || $this->requiresFoodEstimate($healthData)
                || $this->requiresWaterAmount($healthData)
                || $this->requiresCheckInAnswer($healthData)) {
                return false;
            }

            return Approval::required($this->summaryFor($request, $healthData));
        } catch (Throwable $throwable) {
            report($throwable);

            return true;
        }
    }

    private function healthData(Request $request): HealthLogData
    {
        /** @var array<string, mixed> $requestData */
        $requestData = $request->toArray();

        return HealthLogData::fromParsedArray(array_merge(
            $requestData,
            ['is_health_data' => true],
        ));
    }

    private function summaryFor(Request $request, HealthLogData $healthData): string
    {
        $summary = $request->toArray()['summary'] ?? null;

        return is_string($summary) && mb_trim($summary) !== ''
            ? $summary
            : $healthData->formatForDisplay();
    }

    private function requiresWeightUnitClarification(HealthLogData $healthData, User $user): bool
    {
        $heightCm = $user->profile?->height;

        return $healthData->weight !== null
            && ! $healthData->weightUnit instanceof WeightUnit
            && $heightCm !== null
            && BodyMassIndex::looksLikePounds($healthData->weight, $heightCm);
    }

    private function requiresGlucoseUnitClarification(HealthLogData $healthData): bool
    {
        if ($healthData->logType !== HealthEntryType::Glucose) {
            return false;
        }

        if ($healthData->glucoseValue === null || $healthData->glucoseUnit instanceof GlucoseUnit) {
            return false;
        }

        return $healthData->glucoseValue > 0 && $healthData->glucoseValue < 20;
    }

    private function requiresFoodEstimate(HealthLogData $healthData): bool
    {
        return $healthData->logType === HealthEntryType::Food
            && $healthData->calories === null
            && $healthData->carbsGrams === null
            && $healthData->proteinGrams === null
            && $healthData->fatGrams === null;
    }

    private function requiresWaterAmount(HealthLogData $healthData): bool
    {
        return $healthData->logType === HealthEntryType::Water
            && ($healthData->waterMl === null || $healthData->waterMl < 1 || $healthData->waterMl > RecordWaterIntakeAction::MAX_AMOUNT_ML);
    }

    private function requiresCheckInAnswer(HealthLogData $healthData): bool
    {
        if ($healthData->logType !== HealthEntryType::CheckIn) {
            return false;
        }

        if ($healthData->sleepHours !== null) {
            return $healthData->sleepHours < 0 || $healthData->sleepHours > RecordDailyCheckInAction::MAX_SLEEP_HOURS;
        }

        return ! $healthData->sleepQuality instanceof SleepQuality && ! $healthData->stressLevel instanceof StressLevel;
    }

    private function logCheckIn(User $user, HealthLogData $healthData): string
    {
        $timezone = $user->resolveTimezone();
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $day = ($healthData->measuredAt ?? $today)->setTimezone($timezone)->startOfDay();

        $this->dispatchAggregateUserUtcDatesAction->handle($user, $this->recordDailyCheckInAction->handle(
            $user,
            $day->isAfter($today) ? $today : $day,
            $healthData->sleepHours,
            $healthData->sleepQuality,
            $healthData->stressLevel,
        ));

        return (string) json_encode([
            'success' => true,
            'message' => $healthData->formatForDisplay(),
        ]);
    }
}
