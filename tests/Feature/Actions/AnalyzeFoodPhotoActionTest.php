<?php

declare(strict_types=1);

use App\Actions\AnalyzeFoodPhotoAction;
use App\Actions\ApplyNutritionLabel;
use App\Actions\MatchNutritionLabel;
use App\Ai\Agents\FoodPhotoAnalyzerAgent;
use App\Ai\Agents\NutritionLabelMatcherAgent;
use App\Ai\Agents\NutritionLabelReaderAgent;
use App\Data\Billing\PhotoModel;
use App\Data\FoodAnalysisData;
use App\Utilities\Base64Image;
use Illuminate\Http\UploadedFile;

covers(AnalyzeFoodPhotoAction::class, ApplyNutritionLabel::class, MatchNutritionLabel::class);

/**
 * @param  array<string, mixed>  $item
 * @param  array<string, mixed>  $column
 */
function analyzePackagedMeal(array $item, array $column, string $language = 'English', string $languageCode = 'en', ?string $region = null): FoodAnalysisData
{
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [$item + ['name' => 'Snack', 'match_name' => 'sweet bread', 'portion' => 'as pictured', 'grams' => 50,
            'calories' => 200, 'carbs' => 30, 'protein' => 4, 'fat' => 8, 'fiber' => 3]],
        'total_calories' => 200, 'total_carbs' => 30, 'total_protein' => 4, 'total_fat' => 8, 'total_fiber' => 3, 'confidence' => 80,
    ]])->preventStrayPrompts();
    NutritionLabelReaderAgent::fake([[
        'product_aliases' => [$item['match_name'] ?? 'sweet bread'],
        'package' => ['pieces' => null, 'count_text' => null, 'inner_unit_aliases' => []],
        'columns' => [$column + ['flavor' => null, 'flavor_aliases' => [], 'basis_kind' => 'piece', 'basis_text' => 'per unit',
            'basis_grams' => null, 'basis_pieces' => 1, 'package_pieces' => null, 'package_count_text' => null, 'inner_unit_aliases' => [],
            'nutrients' => ['calories' => 95, 'carbs' => 11, 'protein' => null, 'fat' => null, 'fiber' => null]]],
    ]])->preventStrayPrompts();
    NutritionLabelMatcherAgent::fake([['decisions' => [['item_index' => 0, 'column_index' => 0, 'decision' => 'single_declaration',
        'food_evidence' => 'The pictured product.', 'label_evidence' => 'The printed product name.', 'same_unit' => true]]]])->preventStrayPrompts();

    return resolve(AnalyzeFoodPhotoAction::class)->analyzeUsingModel(
        base64_encode(UploadedFile::fake()->image('meal.jpg')->get()), 'image/jpeg', PhotoModel::standard(), $language, $languageCode,
        region: $region, labelPhoto: Base64Image::fromBytes(UploadedFile::fake()->image('label.jpg')->get()),
    );
}

it('applies the same package declaration in every app language', function (string $language, string $code, string $region, string $name, string $portion, string $basisText): void {
    $result = analyzePackagedMeal(
        ['name' => $name, 'match_name' => 'cereal bar', 'portion' => $portion, 'count' => 2, 'count_unit' => 'bar', 'count_kind' => 'whole'],
        ['basis_text' => $basisText, 'inner_unit_aliases' => ['bar']],
        $language, $code, $region,
    );

    expect($result->totalCarbs)->toBe(22.0)
        ->and($result->totalCalories)->toBe(190.0)
        ->and($result->totalProtein)->toBe(4.0)
        ->and($result->items->first()->labelNutrients)->toBe(['calories', 'carbs'])
        ->and($result->items->first()->portion)->toBe($portion);
})->with([
    'English app in Mongolia, Japanese package' => ['English', 'en', 'MN', 'Cereal bars', 'two bars', '1本当たり'],
    'Mongolian app in Japan, French package' => ['Mongolian', 'mn', 'JP', 'Үр тарианы баар', '2 баар', 'par barre'],
    'French app in Mongolia, Japanese package' => ['French', 'fr', 'MN', 'Barres de céréales', 'deux barres', '1本当たり'],
]);

it('scales a declaration only by a pictured quantity that fits its basis', function (array $quantity, array $basis, float $carbs): void {
    $result = analyzePackagedMeal($quantity, $basis);

    expect($result->totalCarbs)->toBe($carbs)
        ->and($result->items->first()->grams)->toBe(50.0)
        ->and($result->items->first()->portion)->toBe('as pictured');
})->with([
    'one bun cut in half, per bun' => [['count' => 1, 'count_unit' => 'bun', 'count_kind' => 'whole'], ['inner_unit_aliases' => ['bun']], 11.0],
    'two bun halves, per bun' => [['count' => 2, 'count_unit' => 'half', 'count_kind' => 'part'], ['inner_unit_aliases' => ['bun']], 30.0],
    'two slices, per slice' => [['count' => 2, 'count_unit' => 'slice', 'count_kind' => 'part'], ['inner_unit_aliases' => ['slice']], 22.0],
    'two slices, per loaf' => [['count' => 2, 'count_unit' => 'slice', 'count_kind' => 'part'], ['inner_unit_aliases' => ['loaf']], 30.0],
    'two fragments, per piece' => [['count' => 2, 'count_unit' => 'piece', 'count_kind' => 'part'], ['inner_unit_aliases' => ['piece']], 30.0],
    'one stick from a printed ten-stick bag' => [['count' => 1, 'count_unit' => 'stick', 'count_kind' => 'whole'],
        ['basis_kind' => 'package', 'basis_pieces' => null, 'package_pieces' => 10, 'package_count_text' => '10 sticks', 'inner_unit_aliases' => ['stick']], 1.1],
    'a whole single-serve bag, per bag' => [['count' => 1, 'count_unit' => 'bag', 'count_kind' => 'package'], ['basis_kind' => 'package', 'basis_pieces' => null], 11.0],
    'one bar of a pack without a printed count' => [['count' => 1, 'count_unit' => 'bar', 'count_kind' => 'whole'], ['basis_kind' => 'package', 'basis_pieces' => null], 30.0],
    'one sachet of a carton without a printed count' => [['count' => 1, 'count_unit' => 'sachet', 'count_kind' => 'package'],
        ['basis_kind' => 'package', 'basis_pieces' => null, 'inner_unit_aliases' => ['sachet']], 30.0],
    'a multi-serving pack, per serving' => [['count' => 1, 'count_unit' => 'pack', 'count_kind' => 'package'], ['basis_kind' => 'serving', 'basis_pieces' => null], 30.0],
    'per 100 g' => [['count' => 2, 'count_unit' => 'bar', 'count_kind' => 'whole'], ['basis_kind' => 'mass', 'basis_pieces' => null, 'basis_grams' => 100], 5.5],
    'per 100 ml' => [['count' => 2, 'count_unit' => 'bar', 'count_kind' => 'whole'], ['basis_kind' => 'volume', 'basis_pieces' => null, 'basis_grams' => 100], 30.0],
    'unknown quantity' => [['count' => null, 'count_unit' => null, 'count_kind' => 'unknown'], ['inner_unit_aliases' => ['bar']], 30.0],
    'legacy item without quantity evidence' => [[], ['inner_unit_aliases' => ['bar']], 30.0],
]);
