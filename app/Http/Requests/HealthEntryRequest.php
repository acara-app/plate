<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\HealthLogData;
use App\Data\ReviewedMealData;
use App\Enums\GlucoseReadingType;
use App\Enums\GlucoseUnit;
use App\Enums\HealthEntryType;
use App\Enums\InsulinType;
use App\Enums\MealType;
use App\Http\Requests\Concerns\ValidatesReviewedMeal;
use App\Http\Requests\Concerns\ValidatesWeight;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** @codeCoverageIgnore */
final class HealthEntryRequest extends FormRequest
{
    use ValidatesReviewedMeal {
        rules as private reviewedMealRules;
        withValidator as private validateReviewedMealTotals;
    }
    use ValidatesWeight;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $logType = $this->input('log_type');
        $webVitals = $this->routeIs('health-entries.*') && $logType === HealthEntryType::Vitals->value;

        /** @var User $user */
        $user = $this->user();
        $range = $user->glucoseUnit()->validationRange();

        return [
            'log_type' => ['required', Rule::enum(HealthEntryType::class)->except([HealthEntryType::Water, HealthEntryType::CheckIn])],

            'glucose_value' => [
                $logType === HealthEntryType::Glucose->value ? 'required' : 'nullable',
                'numeric',
                'min:'.$range['min'],
                'max:'.$range['max'],
            ],
            'glucose_reading_type' => [
                $logType === HealthEntryType::Glucose->value ? 'required' : 'nullable',
                'required_with:glucose_value',
                Rule::enum(GlucoseReadingType::class),
            ],

            'measured_at' => [
                'required',
                'date',
                ...($webVitals && $this->filled('weight')
                    ? ['before:'.now($user->resolveTimezone())->addDay()->startOfDay()->toIso8601String()]
                    : []),
            ],
            'notes' => ['nullable', 'string', 'max:500'],

            'insulin_units' => [
                $logType === HealthEntryType::Insulin->value ? 'required' : 'nullable',
                'numeric',
                'min:0',
                'max:500',
            ],
            'insulin_type' => [
                $logType === HealthEntryType::Insulin->value ? 'required' : 'nullable',
                'required_with:insulin_units',
                Rule::enum(InsulinType::class),
            ],

            'medication_name' => [
                $logType === HealthEntryType::Meds->value ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
            'medication_dosage' => ['nullable', 'string', 'max:100'],

            ...($webVitals
                ? $this->weightRules(required: false)
                : ['weight' => ['nullable', 'numeric', 'min:0', 'max:1000']]),
            'blood_pressure_systolic' => ['nullable', 'integer', 'min:60', 'max:300'],
            'blood_pressure_diastolic' => ['nullable', 'integer', 'min:30', 'max:200'],
            'a1c_value' => ['nullable', 'numeric', 'min:3', 'max:20'],

            'carbs_grams' => [
                'nullable',
                ...($logType === HealthEntryType::Food->value && ! $this->has('items') ? ['required_without_all:protein_grams,fat_grams,calories'] : []),
                'numeric',
                'min:0',
                'max:1000',
            ],
            'protein_grams' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'fat_grams' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'calories' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'fiber_grams' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'meal_type' => ['nullable', Rule::enum(MealType::class)],
            'meal_name' => ['nullable', 'string', 'max:100'],

            'exercise_type' => [
                $logType === HealthEntryType::Exercise->value ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
            'exercise_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            ...($logType === HealthEntryType::Food->value && $this->has('items') ? $this->reviewedMealRules() : []),
        ];
    }

    /**
     * @param  array<array-key, mixed>  $snapToTrackMetadata
     */
    public function healthLogData(array $snapToTrackMetadata = []): HealthLogData
    {
        $data = $this->validated();

        /** @var User $user */
        $user = $this->user();
        if ($user->glucoseUnit() === GlucoseUnit::MmolL && isset($data['glucose_value'])) {
            $glucoseValue = is_numeric($data['glucose_value']) ? (float) $data['glucose_value'] : 0;
            $data['glucose_value'] = GlucoseUnit::mmolLToMgDl($glucoseValue);
        }

        return $data['log_type'] === HealthEntryType::Food->value && isset($data['items'])
            ? ReviewedMealData::fromValidated($data)->toHealthLogDataWithMetadata($snapToTrackMetadata)
            : HealthLogData::fromParsedArray(array_merge($data, ['is_health_data' => true]));
    }

    public function withValidator(Validator $validator): void
    {
        if ($this->input('log_type') === HealthEntryType::Food->value && $this->has('items')) {
            $this->validateReviewedMealTotals($validator);
        }

        $validator->after(function (Validator $validator): void {
            $logType = $this->input('log_type');

            if ($logType === HealthEntryType::Vitals->value) {
                $hasVitals = $this->filled('weight') ||
                    $this->filled('blood_pressure_systolic') ||
                    $this->filled('blood_pressure_diastolic') ||
                    $this->filled('a1c_value');

                if (! $hasVitals) {
                    $validator->errors()->add(
                        'vitals',
                        'Please enter at least one vital sign measurement.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'log_type.required' => 'Please select a log type.',
            'glucose_value.required' => 'Please enter a glucose reading.',
            'glucose_value.numeric' => 'The glucose reading must be a number.',
            'glucose_value.min' => 'Please enter a valid glucose reading.',
            'glucose_value.max' => 'Please enter a valid glucose reading.',
            'glucose_reading_type.required' => 'Please select the type of glucose reading.',
            'glucose_reading_type.required_with' => 'Please select the type of glucose reading.',
            'measured_at.required' => 'Please provide the date and time of the measurement.',
            'measured_at.date' => 'Please provide a valid date and time.',
            'notes.max' => 'Notes cannot exceed 500 characters.',
            'insulin_units.required' => 'Please enter the insulin units.',
            'insulin_units.numeric' => 'Insulin units must be a number.',
            'insulin_type.required' => 'Please select the insulin type.',
            'insulin_type.required_with' => 'Please select the insulin type.',
            'medication_name.required' => 'Please enter the medication name.',
            'carbs_grams.required' => 'Please enter the carbohydrate amount.',
            'carbs_grams.required_without_all' => 'Please enter at least one nutrition value.',
            'exercise_type.required' => 'Please enter the exercise type.',
            'blood_pressure_systolic.min' => 'Systolic blood pressure seems too low.',
            'blood_pressure_systolic.max' => 'Systolic blood pressure seems too high.',
            'blood_pressure_diastolic.min' => 'Diastolic blood pressure seems too low.',
            'blood_pressure_diastolic.max' => 'Diastolic blood pressure seems too high.',
            'a1c_value.min' => 'A1C value seems too low.',
            'a1c_value.max' => 'A1C value seems too high.',
        ];
    }
}
