<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\FoodAnalysisData;
use App\Data\FoodItemData;
use App\Data\NutritionLabelColumnData;
use App\Data\NutritionLabelData;
use App\Utilities\LabelPortion;
use Spatie\LaravelData\DataCollection;

final class ApplyNutritionLabel
{
    private const array TOTALS = [
        'calories' => 'totalCalories', 'carbs' => 'totalCarbs', 'protein' => 'totalProtein',
        'fat' => 'totalFat', 'fiber' => 'totalFiber',
    ];

    /**
     * @param  array<string, mixed>  $panel
     * @param  array<int, array{column: int, unit: ?string}>  $verifiedMatches
     * @param  array<int, int>  $appliedColumns
     */
    public function handle(FoodAnalysisData $baseline, array $panel, array $verifiedMatches = [], array &$appliedColumns = []): FoodAnalysisData
    {
        $appliedColumns = [];
        $label = NutritionLabelData::from($panel);
        $columns = $label->columns;
        $productAliases = $label->productAliases;
        $matches = [];
        $items = $baseline->items->items();
        $common = $label->hasOneReusableColumn() && count($columns[0]->sharedFlavors) >= 2
            && array_all($items, fn (FoodItemData $item): bool => LabelPortion::matches($item->name.' '.$item->matchName, $productAliases));

        foreach ($items as $index => $item) {
            $identity = $item->name.' '.$item->matchName;
            if (! LabelPortion::matches($identity, $productAliases)) {
                continue;
            }

            foreach ($columns as $key => $column) {
                $flavor = $column->flavor;
                if ($label->hasOneCommonColumn() && (count($items) === 1 || $common)
                    && ($column->sharedFlavors === [] || LabelPortion::matches($identity, $column->sharedFlavors))) {
                    $matches[$index][] = $key;
                } elseif ($flavor !== null && LabelPortion::matches($identity, [$flavor, ...$column->flavorAliases])) {
                    $matches[$index][] = $key;
                }
            }
        }

        $used = array_count_values(array_merge([], ...array_values($matches)));
        $changed = [];
        foreach ($items as $index => $item) {
            $keys = $matches[$index] ?? [];
            $verified = $verifiedMatches[$index] ?? null;
            if ($verified === null && (count($keys) !== 1 || (! $common && $used[$keys[0]] !== 1))) {
                continue;
            }

            $columnIndex = $verified['column'] ?? $keys[0];
            $column = $columns[$columnIndex];
            $factor = $this->factor($item, $column, $productAliases, $verified['unit'] ?? null);
            if ($factor === null) {
                continue;
            }

            $updated = clone $item;
            $fields = [];
            foreach (self::TOTALS as $field => $total) {
                $value = $column->nutrients[$field] ?? null;
                if (is_numeric($value) && is_finite((float) $value) && $value >= 0) {
                    $updated->{$field} = round((float) $value * $factor, 1);
                    $fields[] = $field;
                    $changed[$field] = $total;
                }
            }

            if ($fields !== []) {
                $updated->labelNutrients = $fields;
                $items[$index] = $updated;
                $appliedColumns[$index] = $columnIndex;
            }
        }

        $result = clone $baseline;
        $result->nutritionLabel = $panel;

        if ($changed === []) {
            return $result;
        }

        $result->items = new DataCollection(FoodItemData::class, $items);
        foreach ($changed as $field => $total) {
            $result->{$total} = round(array_sum(array_map(fn (FoodItemData $item): float => $item->{$field} ?? 0.0, $items)), 1);
        }

        return $result;
    }

    /**
     * @param  list<string>  $productAliases
     */
    private function factor(FoodItemData $item, NutritionLabelColumnData $column, array $productAliases, ?string $verifiedUnit): ?float
    {
        if (! $column->hasSupportedBasis()) {
            return null;
        }

        $kind = $column->basisKind;
        $innerAliases = $column->innerUnitAliases;
        if ($kind === 'piece' && array_diff($innerAliases, ['piece', 'item', 'unit', 'each']) === []) {
            $innerAliases = [...$productAliases, 'piece', 'ширхэг'];
        }

        if ($verifiedUnit !== null && LabelPortion::isInnerUnit($verifiedUnit, $item->portion)) {
            $innerAliases[] = $verifiedUnit;
        }

        $pieces = LabelPortion::count($item->portion, $innerAliases);
        if ($kind === 'package') {
            $packs = LabelPortion::count($item->portion, ['package', 'pack', 'савлагаа']);
            $perPackage = $column->packagePieces;
            if ($packs !== null) {
                return $packs;
            }

            if ($pieces !== null && is_int($perPackage) && $perPackage > 0 && mb_trim((string) $column->packageCountText) !== '') {
                return $pieces / $perPackage;
            }
        }

        if (in_array($kind, ['piece', 'serving'], true) && $pieces !== null && ($column->basisPieces ?? 0) > 0) {
            return $pieces / $column->basisPieces;
        }

        if (($column->basisGrams ?? 0) > 0 && $item->grams > 0) {
            return $item->grams / $column->basisGrams;
        }

        return null;
    }
}
