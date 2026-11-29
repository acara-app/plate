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
     * @param  array<int, array<string, mixed>>  $trace
     * @param  array<int, array{column: int, unit: ?string}>  $verifiedMatches
     */
    public function handle(FoodAnalysisData $baseline, array $panel, array &$trace = [], array $verifiedMatches = []): FoodAnalysisData
    {
        $trace = [];
        $label = NutritionLabelData::from($panel);
        $columns = $label->columns;
        $productAliases = $label->productAliases;
        $matches = [];
        $items = $baseline->items->items();
        $common = count($columns) === 1 && $columns[0]->flavor === null && count($columns[0]->sharedFlavors) >= 2
            && in_array($columns[0]->basisKind, ['mass', 'piece', 'serving'], true)
            && array_all($items, fn (FoodItemData $item): bool => LabelPortion::matches($item->name.' '.$item->matchName, $productAliases));

        foreach ($items as $index => $item) {
            $identity = $item->name.' '.$item->matchName;
            if (! LabelPortion::matches($identity, $productAliases)) {
                continue;
            }

            foreach ($columns as $key => $column) {
                $flavor = $column->flavor;
                if ($flavor === null && count($columns) === 1 && (count($items) === 1 || $common)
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
            $trace[$index] = ['status' => 'fallback', 'reason' => 'no_unique_product_flavor', 'applied_fields' => []];
            $verified = $verifiedMatches[$index] ?? null;
            if ($verified === null && (count($keys) !== 1 || (! $common && $used[$keys[0]] !== 1))) {
                continue;
            }

            $columnIndex = $verified['column'] ?? $keys[0];
            $column = $columns[$columnIndex];
            [$factor, $reason] = $this->factor($item, $column, $productAliases, $verified['unit'] ?? null);
            $trace[$index]['reason'] = $reason;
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
                $trace[$index] = ['status' => 'applied', 'reason' => $reason, 'column_index' => $columnIndex, 'factor' => $factor, 'applied_fields' => $fields];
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
     * @return array{?float, string}
     */
    private function factor(FoodItemData $item, NutritionLabelColumnData $column, array $productAliases, ?string $verifiedUnit): array
    {
        $kind = $column->basisKind;
        if (mb_trim($column->basisText) === '' || in_array($kind, ['unknown', 'volume'], true)) {
            return [null, 'unsupported_basis'];
        }

        $innerAliases = $column->innerUnitAliases;
        if ($kind === 'piece' && array_diff($innerAliases, ['piece', 'item', 'unit', 'each']) === []) {
            $innerAliases = [...$productAliases, 'piece', 'ширхэг'];
        }

        if ($verifiedUnit !== null && LabelPortion::isInnerUnit($verifiedUnit, $item->portion)) {
            $innerAliases[] = $verifiedUnit;
        }

        $fragmentCount = false;
        $pieces = LabelPortion::count($item->portion, $innerAliases, $fragmentCount);
        if ($kind === 'package') {
            $packs = LabelPortion::count($item->portion, ['package', 'pack', 'савлагаа']);
            $perPackage = $column->packagePieces;
            if ($packs !== null) {
                return [$packs, 'fixed_package_count'];
            }

            if ($pieces !== null && is_int($perPackage) && $perPackage > 0 && mb_trim((string) $column->packageCountText) !== '') {
                return [$pieces / $perPackage, 'fixed_pieces_per_package'];
            }
        }

        if (in_array($kind, ['piece', 'serving'], true) && $pieces !== null && ($column->basisPieces ?? 0) > 0) {
            return [$pieces / $column->basisPieces, 'fixed_piece_count'];
        }

        if (($column->basisGrams ?? 0) > 0 && $item->grams > 0) {
            return [$item->grams / $column->basisGrams, 'fixed_grams'];
        }

        return [null, $fragmentCount ? 'fragments_without_whole_unit_equivalence' : 'incompatible_fixed_portion'];
    }
}
