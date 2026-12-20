import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import useWeightUnit from '@/hooks/use-weight-unit';
import {
    displayWeight,
    exactPounds,
    parseMeasurement,
    weightInKg,
    type WeightUnit,
} from '@/lib/body-measurements';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

export default function WeightField({
    kg,
    errors,
    required = false,
}: {
    kg: number | null;
    errors: Record<string, string>;
    required?: boolean;
}) {
    const { t } = useTranslation('common');
    const preferred = useWeightUnit();
    const [unit, setUnit] = useState<WeightUnit>(preferred);
    const [value, setValue] = useState(
        kg === null ? '' : displayWeight(kg, preferred),
    );
    const [exactKg, setExactKg] = useState(kg);

    function switchUnit(next: WeightUnit) {
        setUnit(next);
        setValue(exactKg === null ? '' : displayWeight(exactKg, next));
    }

    return (
        <div className="flex min-w-0 flex-col gap-2">
            <Label htmlFor="weight">
                {t('health_entries.vitals.weight_label')}
            </Label>
            <div className="flex items-center gap-2">
                <Input
                    id="weight"
                    type="number"
                    inputMode="decimal"
                    step="any"
                    required={required}
                    className="h-11 min-w-0 flex-1 text-lg tabular-nums"
                    value={value}
                    aria-invalid={!!errors.weight}
                    onChange={(event) => {
                        const next = event.target.value;
                        const amount = parseMeasurement(next);
                        setValue(next);
                        setExactKg(
                            amount === null ? null : weightInKg(amount, unit),
                        );
                    }}
                />
                <input
                    type="hidden"
                    name="weight"
                    value={
                        exactKg === null
                            ? ''
                            : unit === 'kg'
                              ? exactKg
                              : exactPounds(exactKg)
                    }
                />
                <fieldset className="flex shrink-0 rounded-xl bg-muted p-1">
                    <legend className="sr-only">
                        {t('onboarding.biometrics.units')}
                    </legend>
                    {(['lb', 'kg'] as const).map((option) => (
                        <label key={option} className="cursor-pointer">
                            <input
                                className="peer sr-only"
                                type="radio"
                                name="weight_unit"
                                value={option}
                                checked={unit === option}
                                onChange={() => switchUnit(option)}
                            />
                            <span className="flex h-9 min-w-11 items-center justify-center rounded-lg px-2 text-sm font-medium text-muted-foreground peer-checked:bg-background peer-checked:text-foreground peer-checked:shadow-xs peer-focus-visible:ring-2 peer-focus-visible:ring-ring">
                                {t(`onboarding.biometrics.unit_${option}`)}
                            </span>
                        </label>
                    ))}
                </fieldset>
            </div>
            <InputError message={errors.weight ?? errors.weight_unit} />
            {errors.confirm_weight_kg && (
                <label
                    key={`${unit}:${value}:${errors.confirm_weight_kg}`}
                    className="flex items-start gap-2 rounded-xl bg-muted p-3 text-sm"
                >
                    <input
                        type="checkbox"
                        name="confirm_weight_kg"
                        value={errors.confirm_weight_kg}
                        className="mt-0.5 size-4 shrink-0 accent-primary"
                    />
                    {t('health_entries.trackers.confirm_weight', {
                        weight: errors.confirm_weight_kg,
                    })}
                </label>
            )}
        </div>
    );
}
