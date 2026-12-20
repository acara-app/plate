<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Enums\WeightUnit;
use App\Services\BodyMassIndex;
use Closure;
use Illuminate\Validation\Rule;

trait ValidatesWeight
{
    public function confirmedWeightKg(): ?float
    {
        return $this->validated('confirm_weight_kg') === null ? null : $this->float('confirm_weight_kg');
    }

    /** @return array<string, array<int, mixed>> */
    private function weightRules(bool $required): array
    {
        return [
            'confirm_weight_kg' => ['sometimes', 'numeric'],
            'weight_unit' => [$required ? 'required' : 'sometimes', Rule::enum(WeightUnit::class)],
            'weight' => [
                'bail',
                $required ? 'required' : 'nullable',
                'numeric',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $unit = WeightUnit::fromInput($this->input('weight_unit')) ?? WeightUnit::Kg;
                    if (! is_numeric($value) || ! BodyMassIndex::isWeightInRange(round($unit->toKg((float) $value), 4))) {
                        $fail(__('common.health_entries.trackers.weight_range'));
                    }
                },
            ],
        ];
    }
}
