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

function fixedFood(string $name, string $portion, float $grams): array
{
    return ['name' => $name, 'match_name' => $name, 'portion' => $portion, 'grams' => $grams,
        'carbs' => 18, 'calories' => 130, 'fat' => 3, 'protein' => 4, 'fiber' => 1.2];
}

it('uses a declared count or weight while keeping the analyzed portion and any unprinted nutrients', function (string $portion, string $kind, array $basis, float $expected): void {
    $before = FoodAnalysisData::from([
        'items' => [fixedFood('Chocolate stick', $portion, 7.1)],
        'total_carbs' => 18, 'total_calories' => 130, 'total_fat' => 3, 'total_protein' => 4, 'total_fiber' => 1.2, 'confidence' => 75,
    ]);
    $columns = [labelColumn(null, $kind, $basis, 420, 40)];
    $panel = ['product_aliases' => ['chocolate stick'], 'columns' => $columns, 'package' => ['pieces' => 10]];
    $after = resolve(ApplyNutritionLabel::class)->handle($before, $panel);

    expect($after->totalCarbs)->toBe($expected)
        ->and($after->items->first()->grams)->toBe(7.1)
        ->and($after->items->first()->portion)->toBe($portion)
        ->and($after->items->first()->fiber)->toBe(1.2)
        ->and($after->totalFiber)->toBe(1.2)
        ->and($after->nutritionLabel)->toBe($panel)
        ->and($before->totalCarbs)->toBe(18.0);
})->with([
    'one stick of ten' => ['1 stick', 'package', ['package_pieces' => 10, 'package_count_text' => '10 sticks', 'inner_unit_aliases' => ['stick']], 4.0],
    'Mongolian generic piece count' => ['2 ширхэг', 'piece', ['basis_pieces' => 1, 'inner_unit_aliases' => ['piece']], 80.0],
    'Mongolian inner count' => ['2 ширхэг савх', 'package', ['package_pieces' => 10, 'package_count_text' => '10 sticks', 'inner_unit_aliases' => ['stick']], 8.0],
    'Mongolian half of an explicitly named unit' => ['хагас савх', 'piece', ['basis_pieces' => 1, 'inner_unit_aliases' => ['stick']], 20.0],
    'unprinted bag count' => ['1 stick', 'package', [], 18.0],
    'sachet in outer carton' => ['1 sachet', 'package', [], 18.0],
    'partial product without gram basis' => ['1 slice of chocolate stick', 'piece', ['basis_pieces' => 1], 18.0],
    'explicit mass basis' => ['1 stick', 'mass', ['basis_grams' => 100], 2.8],
]);

it('distinguishes a count of food fragments from the label unit while preserving the fixed portion', function (string $portion, array $units, ?float $printedGrams, float $expectedCarbs): void {
    $before = FoodAnalysisData::from(['items' => [fixedFood('Chocolate sandwich', $portion, 75)], 'total_carbs' => 18,
        'total_calories' => 130, 'total_protein' => 4, 'total_fat' => 3, 'confidence' => 75]);
    $column = labelColumn(null, 'piece', ['basis_pieces' => 1, 'basis_grams' => $printedGrams,
        'inner_unit_aliases' => $units], 180, 24);
    $panel = ['product_aliases' => ['sandwich'], 'columns' => [$column]];

    $after = resolve(ApplyNutritionLabel::class)->handle($before, $panel);

    expect($after->totalCarbs)->toBe($expectedCarbs)
        ->and($after->items->first()->portion)->toBe($portion)
        ->and($after->items->first()->grams)->toBe(75.0);
})->with([
    'unspecified sandwich fragments' => ['4 small sandwich pieces; filling uncertain', ['sandwich', 'piece'], null, 18.0],
    'pieces of a bigger food' => ['4 pieces of chocolate', ['sandwich', 'piece'], null, 18.0],
    'explicitly counted whole sandwiches' => ['2 whole sandwiches', ['sandwich', 'piece'], null, 48.0],
    'explicit count in parentheses' => ['4 sandwich pieces (2 whole sandwiches)', ['sandwich', 'piece'], null, 48.0],
    'independent label weight for fragments' => ['4 sandwich pieces', ['sandwich', 'piece'], 50.0, 36.0],
    'literal counted piece with no other noun' => ['2 pieces', ['piece'], null, 48.0],
    'label explicitly defines a chocolate piece' => ['4 small chocolate pieces', ['chocolate piece'], null, 96.0],
    'Mongolian classifier for whole sandwiches' => ['2 ширхэг сэндвич', ['sandwich', 'piece'], null, 48.0],
    'Mongolian count of cut sandwich pieces' => ['4 ширхэг сэндвичийн хэрчим', ['sandwich', 'piece'], null, 18.0],
    'Mongolian sandwich fragments' => ['4 жижиг хэсэг сэндвич', ['sandwich', 'piece'], null, 18.0],
]);

it('matches two flavors to distinct frozen items independently of column order and preserves ambiguous items', function (): void {
    $plain = fixedFood('Custard sandwich', '1 sandwich', 42);
    $cocoa = fixedFood('Chocolate sandwich', '1 sandwich', 51);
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
