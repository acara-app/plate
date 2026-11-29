<?php

declare(strict_types=1);

use App\Actions\ApplyNutritionLabel;
use App\Data\FoodAnalysisData;

covers(ApplyNutritionLabel::class);

function labelColumn(?string $flavor, string $kind, array $basis, float $calories, float $carbs): array
{
    return $basis + [
        'flavor' => $flavor,
        'flavor_aliases' => $flavor === null ? [] : [$flavor],
        'basis_kind' => $kind, 'basis_text' => 'declared basis',
        'basis_grams' => null, 'basis_pieces' => null, 'package_pieces' => null,
        'package_count_text' => null, 'inner_unit_aliases' => [],
        'nutrients' => ['calories' => $calories, 'carbs' => $carbs, 'fiber' => null],
    ];
}

function fixedFood(string $name, string $portion, float $grams, array $quantity = []): array
{
    return $quantity + ['name' => $name, 'match_name' => $name, 'portion' => $portion, 'grams' => $grams,
        'carbs' => 18, 'calories' => 130, 'fat' => 3, 'protein' => 4, 'fiber' => 1.2];
}

it('matches two flavors to distinct frozen items independently of column order and preserves ambiguous items', function (): void {
    $sandwich = ['count' => 1, 'count_unit' => 'sandwich', 'count_kind' => 'whole'];
    $plain = fixedFood('Custard sandwich', '1 sandwich', 42, $sandwich);
    $cocoa = fixedFood('Chocolate sandwich', '1 sandwich', 51, $sandwich);
    $baseline = FoodAnalysisData::from(['items' => [$plain, $cocoa], 'total_carbs' => 36,
        'total_calories' => 260, 'total_fat' => 6, 'total_protein' => 8, 'total_fiber' => 2.4, 'confidence' => 71]);
    $panel = [
        'product_aliases' => ['sandwich'], 'package' => ['pieces' => 2, 'count_text' => '1 custard + 1 chocolate', 'inner_unit_aliases' => ['sandwich']],
        'columns' => [labelColumn('chocolate', 'piece', ['basis_pieces' => 1, 'inner_unit_aliases' => ['sandwich']], 117, 18.4),
            labelColumn('custard', 'piece', ['basis_pieces' => 1, 'inner_unit_aliases' => ['sandwich']], 119, 18.8)],
    ];
    $action = resolve(ApplyNutritionLabel::class);
    $applied = [];
    $result = $action->handle($baseline, $panel, appliedColumns: $applied);
    expect($applied[0])->toBe(1)
        ->and($result->items->first()->calories)->toBe(119.0)
        ->and($result->totalCalories)->toBe(236.0)
        ->and($result->totalCarbs)->toBe(37.2)
        ->and($result->items->first()->labelNutrients)->toBe(['calories', 'carbs'])
        ->and($result->items->last()->grams)->toBe(51.0);

    $panel['product_aliases'] = ['potato chip'];
    expect($action->handle($baseline, $panel)->totalCalories)->toBe(260.0);
});

it('applies one explicitly common declaration separately to each matching fixed portion', function (): void {
    $items = [fixedFood('Purple sweet potato mini doughnut', '1 mini doughnut', 20),
        fixedFood('Chocolate mini doughnut', '2 mini doughnuts', 36)];
    $baseline = FoodAnalysisData::from(['items' => $items, 'total_carbs' => 36, 'total_calories' => 260,
        'total_protein' => 8, 'total_fat' => 6, 'confidence' => 80]);
    $column = labelColumn(null, 'mass', ['basis_grams' => 100], 400, 58);
    $panel = ['product_aliases' => ['mini doughnut'], 'columns' => [
        $column + ['shared_flavors' => ['purple sweet potato', 'chocolate']],
    ]];
    $action = resolve(ApplyNutritionLabel::class);
    $result = $action->handle($baseline, $panel);

    expect($result->totalCalories)->toBe(224.0)
        ->and($result->items->first()->calories)->toBe(80.0)
        ->and($result->items->last()->calories)->toBe(144.0)
        ->and($result->items->last()->grams)->toBe(36.0)
        ->and($result->items->last()->portion)->toBe('2 mini doughnuts');

    $panel['columns'][0]['shared_flavors'] = ['purple sweet potato', 'strawberry'];
    $partiallyMatched = $action->handle($baseline, $panel);
    expect($partiallyMatched->items->first()->calories)->toBe(80.0)
        ->and($partiallyMatched->items->last()->calories)->toBe(130.0);

    $panel['columns'] = [$column];
    expect($action->handle($baseline, $panel)->totalCalories)->toBe(260.0);
    $panel['columns'] = [labelColumn(null, 'package', ['package_pieces' => 3, 'package_count_text' => '3 doughnuts'], 400, 58)
        + ['shared_flavors' => ['purple sweet potato', 'chocolate']]];
    expect($action->handle($baseline, $panel)->totalCalories)->toBe(260.0);
});
