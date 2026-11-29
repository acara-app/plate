<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\FoodAnalysisData;
use App\Data\FoodItemData;
use App\Data\NutritionLabelColumnData;
use App\Data\NutritionLabelData;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

final class ApplyNutritionLabel
{
    private const array TOTALS = [
        'calories' => 'totalCalories', 'carbs' => 'totalCarbs', 'protein' => 'totalProtein',
        'fat' => 'totalFat', 'fiber' => 'totalFiber',
    ];

    private const array GENERIC_NAMES = ['', 'food', 'product', 'item', 'snack', 'piece', 'flavor', 'pack', 'package', 'serving'];

    private const array GENERIC_UNITS = ['', 'piece', 'item', 'unit', 'each'];

    /**
     * @param  array<string, mixed>  $panel
     * @param  array<int, array{column: int, same_unit: bool}>  $verifiedMatches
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
            && array_all($items, fn (FoodItemData $item): bool => $this->isNamedBy($item, $productAliases));

        foreach ($items as $index => $item) {
            if (! $this->isNamedBy($item, $productAliases)) {
                continue;
            }

            foreach ($columns as $key => $column) {
                $flavor = $column->flavor;
                if ($label->hasOneCommonColumn() && (count($items) === 1 || $common)
                    && ($column->sharedFlavors === [] || $this->isNamedBy($item, $column->sharedFlavors))) {
                    $matches[$index][] = $key;
                } elseif ($flavor !== null && $this->isNamedBy($item, [$flavor, ...$column->flavorAliases])) {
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
            $factor = $this->factor($item, $column, $verified['same_unit'] ?? false);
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

    private function factor(FoodItemData $item, NutritionLabelColumnData $column, bool $sameUnit): ?float
    {
        if (! $column->hasSupportedBasis()) {
            return null;
        }

        $count = in_array($item->countKind, ['whole', 'part', 'package'], true) && ($item->count ?? 0.0) > 0 ? $item->count : null;
        $units = array_diff(array_map($this->normalize(...), $column->innerUnitAliases), self::GENERIC_UNITS);
        $namesUnit = in_array($this->normalize((string) $item->countUnit), $units, true);
        $countsUnit = $namesUnit || ($item->countKind === 'whole' && ($units === [] || $sameUnit));
        $perPackage = $column->packagePieces;

        if ($count !== null && $column->basisKind === 'package') {
            if ($countsUnit && is_int($perPackage) && $perPackage > 0 && mb_trim((string) $column->packageCountText) !== '') {
                return $count / $perPackage;
            }

            if ($sameUnit && ! $namesUnit && $item->countKind === 'package') {
                return $count;
            }
        }

        if ($count !== null && $countsUnit && in_array($column->basisKind, ['piece', 'serving'], true) && ($column->basisPieces ?? 0) > 0) {
            return $count / $column->basisPieces;
        }

        if (($column->basisGrams ?? 0) > 0 && $item->grams > 0) {
            return $item->grams / $column->basisGrams;
        }

        return null;
    }

    /** @param list<string> $aliases */
    private function isNamedBy(FoodItemData $item, array $aliases): bool
    {
        $name = ' '.$this->normalize((string) $item->matchName).' ';
        $terms = array_diff(array_map($this->normalize(...), $aliases), self::GENERIC_NAMES);

        return array_any($terms, fn (string $term): bool => str_contains($name, ' '.$term.' '));
    }

    private function normalize(string $text): string
    {
        $words = explode(' ', mb_trim(preg_replace('/[^\p{L}\d]+/u', ' ', mb_strtolower($text)) ?? ''));

        return implode(' ', array_map(fn (string $word): string => preg_match('/^[a-z]{3,}$/', $word) === 1 ? Str::singular($word) : $word, $words));
    }
}
