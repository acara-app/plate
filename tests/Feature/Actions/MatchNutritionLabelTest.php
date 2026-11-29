<?php

declare(strict_types=1);

use App\Actions\MatchNutritionLabel;
use App\Ai\Agents\NutritionLabelMatcherAgent;
use App\Data\FoodAnalysisData;
use App\Utilities\Base64Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Laravel\Ai\Prompts\AgentPrompt;

covers(MatchNutritionLabel::class);

beforeEach(function (): void {
    $this->photo = Base64Image::fromBytes(UploadedFile::fake()->image('food.jpg')->get());
    $this->label = Base64Image::fromBytes(UploadedFile::fake()->image('label.jpg')->get());
    $this->panel = ['product_aliases' => ['braided bread stick'], 'columns' => [[
        'flavor' => null, 'shared_flavors' => [], 'flavor_aliases' => [],
        'basis_kind' => 'piece', 'basis_text' => 'per stick', 'basis_grams' => null, 'basis_pieces' => 1,
        'package_pieces' => null, 'package_count_text' => null, 'inner_unit_aliases' => ['stick'],
        'nutrients' => ['calories' => 87, 'carbs' => 14.2, 'fiber' => null],
    ]]];
    $this->decision = ['item_index' => 0, 'column_index' => 0, 'decision' => 'single_declaration',
        'food_evidence' => 'Whole braided bread sticks with chocolate chips.', 'label_evidence' => 'Chocolate chip braided bread sticks.'];
});

function frozenTwists(string $portion): FoodAnalysisData
{
    return FoodAnalysisData::from(['items' => [[
        'name' => 'Chocolate bread twists', 'match_name' => 'bread with chocolate bits', 'grams' => 81,
        'portion' => $portion, 'carbs' => 38, 'calories' => 212, 'protein' => 5, 'fat' => 6, 'fiber' => 2,
    ]], 'total_calories' => 212, 'total_carbs' => 38, 'total_protein' => 5, 'total_fat' => 6, 'total_fiber' => 2, 'confidence' => 78]);
}

it('only converts an established whole unit counted in the original portion', function (string $portion, ?string $noun, array $override, float $expectedCarbs, float $expectedCalories): void {
    $fixed = frozenTwists($portion);
    $choice = $override + $this->decision + ['same_inner_unit' => $noun];
    NutritionLabelMatcherAgent::fake([['decisions' => [$choice]]])->preventStrayPrompts();

    $result = resolve(MatchNutritionLabel::class)->handle($fixed, $this->panel, $this->photo->base64(), $this->photo->mimeType, $this->label);

    expect($result->totalCarbs)->toBe($expectedCarbs)
        ->and($result->totalCalories)->toBe($expectedCalories)
        ->and($result->items->first()->grams)->toBe(81.0)
        ->and($result->items->first()->portion)->toBe($portion)
        ->and($result->items->first()->fiber)->toBe(2.0);
    NutritionLabelMatcherAgent::assertPrompted(fn (AgentPrompt $prompt): bool => count($prompt->attachments) === 2);
})->with([
    'two twists, each a whole labeled bread stick' => ['2 large twists', 'twists', [], 28.4, 174.0],
    'quoted noun does not appear in portion' => ['2 large twists', 'sticks', [], 38.0, 212.0],
    'two slices do not establish two whole sticks' => ['2 slices', 'slices', [], 38.0, 212.0],
    'a gram count does not establish a piece count' => ['81 grams', 'grams', [], 38.0, 212.0],
    'unresolved flavor with an erroneously returned column' => ['2 twists', 'twists', ['decision' => 'flavor_unresolved'], 38.0, 212.0],
    'out of range column' => ['2 twists', 'twists', ['column_index' => 1], 38.0, 212.0],
    'no printed product evidence' => ['2 twists', 'twists', ['label_evidence' => ''], 38.0, 212.0],
]);

it('retains each frozen component when a whole-product label is visually linked to only the baked base', function (): void {
    $base = frozenTwists('1 pastry base');
    $pastry = array_replace($base->items->first()->toArray(), ['name' => 'Pastry base', 'match_name' => 'pastry shell']);
    $filling = array_replace($pastry, ['name' => 'Custard filling', 'match_name' => 'custard', 'grams' => 25, 'portion' => '1 filling', 'carbs' => 9, 'calories' => 70]);
    $baseline = FoodAnalysisData::from(array_replace($base->toArray(), ['items' => [$pastry, $filling], 'total_carbs' => 47, 'total_calories' => 282]));
    $panel = $this->panel;
    $panel['product_aliases'] = ['custard tart'];
    $panel['columns'][0] = array_replace($panel['columns'][0], ['basis_kind' => 'mass', 'basis_text' => 'per 100 g of custard tart',
        'basis_grams' => 100, 'basis_pieces' => null]);
    $choice = ['food_evidence' => 'Individual baked shell.', 'label_evidence' => 'Whole custard tart.', 'same_inner_unit' => null] + $this->decision;
    NutritionLabelMatcherAgent::fake([['decisions' => [$choice, ['item_index' => 1, 'decision' => 'product_unverified', 'column_index' => null] + $choice]]])->preventStrayPrompts();

    $result = resolve(MatchNutritionLabel::class)->handle($baseline, $panel, $this->photo->base64(), $this->photo->mimeType, $this->label);

    expect($result->totalCarbs)->toBe(47.0)
        ->and($result->totalCalories)->toBe(282.0)
        ->and($result->items->toArray())->toBe($baseline->items->toArray())
        ->and($result->nutritionLabel)->toBe($panel);
});

it('uses one common declaration at the frozen weight of each verified member of an assortment', function (): void {
    $fixed = frozenTwists('1 dark twist');
    $first = $fixed->items->first()->toArray();
    $second = array_replace($first, ['name' => 'Golden bread twist', 'portion' => '1 golden twist', 'grams' => 40]);
    $baseline = FoodAnalysisData::from(array_replace($fixed->toArray(), ['items' => [$first, $second]]));
    $panel = $this->panel;
    $panel['columns'][0] = array_replace($panel['columns'][0], ['basis_kind' => 'mass', 'basis_text' => 'per 100 g',
        'basis_pieces' => null, 'basis_grams' => 100, 'shared_flavors' => ['ココア', 'バニラ']]);
    $choice = ['decision' => 'shared_declaration', 'same_inner_unit' => null] + $this->decision;
    NutritionLabelMatcherAgent::fake([['decisions' => [$choice, ['item_index' => 1] + $choice]]])->preventStrayPrompts();

    $result = resolve(MatchNutritionLabel::class)->handle($baseline, $panel, $this->photo->base64(), $this->photo->mimeType, $this->label);

    expect($result->items->first()->calories)->toBe(70.5)
        ->and($result->items->last()->calories)->toBe(34.8)
        ->and($result->items->last()->grams)->toBe(40.0)
        ->and($result->totalCalories)->toBe(105.3);
});

it('keeps the photo estimate without a visual comparison when no declaration has a usable basis', function (string $basisKind, string $basisText): void {
    NutritionLabelMatcherAgent::fake([['decisions' => [['same_inner_unit' => 'twists'] + $this->decision]]]);
    $panel = $this->panel;
    $panel['columns'][0] = array_replace($panel['columns'][0], ['basis_kind' => $basisKind, 'basis_text' => $basisText]);

    $result = resolve(MatchNutritionLabel::class)->handle(frozenTwists('2 large twists'), $panel, $this->photo->base64(), $this->photo->mimeType, $this->label);

    expect($result->totalCarbs)->toBe(38.0)
        ->and($result->nutritionLabel)->toBe($panel);
    NutritionLabelMatcherAgent::assertNeverPrompted();
})->with([
    'per volume' => ['volume', 'per 100 ml'],
    'unreadable basis' => ['unknown', ''],
]);

it('keeps the first-pass result when too little time is left for a visual comparison', function (): void {
    NutritionLabelMatcherAgent::fake([['decisions' => [['same_inner_unit' => 'twists'] + $this->decision]]]);

    $result = resolve(MatchNutritionLabel::class)->handle(frozenTwists('2 large twists'), $this->panel, $this->photo->base64(), $this->photo->mimeType, $this->label, deadline: now()->addSeconds(5));

    expect($result->totalCarbs)->toBe(38.0)
        ->and($result->nutritionLabel)->toBe($this->panel);
    NutritionLabelMatcherAgent::assertNeverPrompted();
});

it('returns the transcription and the frozen nutrition when the visual comparison fails', function (): void {
    Exceptions::fake();
    NutritionLabelMatcherAgent::fake(fn (): never => throw new RuntimeException('unavailable'));
    $baseline = frozenTwists('2 large twists');

    $result = resolve(MatchNutritionLabel::class)->handle($baseline, $this->panel, $this->photo->base64(), $this->photo->mimeType, $this->label);

    expect($result->totalCarbs)->toBe(38.0)
        ->and($result->nutritionLabel)->toBe($this->panel);
    Exceptions::assertReported(RuntimeException::class);
});
