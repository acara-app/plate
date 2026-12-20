import type { WeightUnit } from '@/lib/body-measurements';
import { usePage } from '@inertiajs/react';

export default function useWeightUnit(): WeightUnit {
    return usePage<{ weightUnit: WeightUnit }>().props.weightUnit;
}
