<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\WeightUnit;
use App\Http\Requests\Concerns\ResolvesSelectedDay;
use App\Http\Requests\Concerns\ValidatesWeight;
use Illuminate\Foundation\Http\FormRequest;

final class StoreDailyWeightRequest extends FormRequest
{
    use ResolvesSelectedDay;
    use ValidatesWeight;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'date' => $this->selectedDayRules(),
            ...$this->weightRules(required: true),
        ];
    }

    public function weightUnit(): WeightUnit
    {
        return WeightUnit::from($this->string('weight_unit')->value());
    }
}
