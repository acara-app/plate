<?php

declare(strict_types=1);

use App\Ai\Agents\FoodPhotoAnalyzerAgent;
use App\Ai\Agents\NutritionLabelReaderAgent;
use App\Http\Controllers\SnapToTrack\AnalyzeSnapToTrackPhotoController;
use App\Models\AiUsage;
use App\Models\AnalysisDraft;
use App\Models\HealthSyncSample;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\actingAs;

covers(AnalyzeSnapToTrackPhotoController::class);

function fakeAuthenticatedAnalysis(): void
{
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [
            ['name' => 'Avocado toast', 'calories' => 320, 'protein' => 9, 'carbs' => 30, 'fat' => 19, 'portion' => '1 slice'],
        ],
        'total_calories' => 320,
        'total_protein' => 9,
        'total_carbs' => 30,
        'total_fat' => 19,
        'confidence' => 74,
    ]]);
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

it('analyzes an uploaded photo, logs the meal and opens it', function (): void {
    fakeAuthenticatedAnalysis();

    $response = actingAs($this->user)->post(route('snap-to-track.analyze'), [
        'photo' => UploadedFile::fake()->image('meal.jpg'),
    ]);

    $draft = AnalysisDraft::query()->sole();
    $meal = HealthSyncSample::query()->where('user_id', $this->user->id)->orderBy('id')->first();

    expect($draft->source->value)->toBe('authenticated_snap_to_track')
        ->and($draft->isConsumed())->toBeTrue()
        ->and($meal->group_id)->toBe($draft->health_group_id)
        ->and($meal->metadata['snap_to_track']['items'][0]['name'])->toBe('Avocado toast')
        ->and($meal->metadata['snap_to_track'])->not->toHaveKey('nutrition_label');

    $response->assertRedirectToRoute('health-entries.show', $meal)
        ->assertInertiaFlash('analytics', [
            'name' => 'snap_to_track_app_meal_logged',
            'properties' => ['source' => 'authenticated_snap_to_track', 'items_count' => 1, 'confidence_band' => 'medium'],
        ]);
});

it('saves nothing when no food is found in the photo', function (): void {
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [],
        'total_calories' => 0,
        'total_protein' => 0,
        'total_carbs' => 0,
        'total_fat' => 0,
        'confidence' => 10,
    ]]);

    actingAs($this->user)->post(route('snap-to-track.analyze'), [
        'photo' => UploadedFile::fake()->image('desk.jpg'),
    ])->assertRedirect(route('snap-to-track.index'))
        ->assertSessionHasErrors('photo');

    expect(AnalysisDraft::query()->count())->toBe(0)
        ->and(HealthSyncSample::query()->count())->toBe(0);
});

it('logs the pictured portion using nutrition from the optional label photo', function (): void {
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [[
            'name' => 'Wafer stick', 'match_name' => 'wafer stick', 'portion' => '1 stick', 'grams' => 7.25,
            'count' => 1, 'count_unit' => 'stick', 'count_kind' => 'whole', 'calories' => 65, 'carbs' => 8, 'protein' => 1, 'fat' => 2, 'fiber' => 1,
        ]],
        'total_calories' => 65, 'total_carbs' => 8, 'total_protein' => 1,
        'total_fat' => 2, 'total_fiber' => 1, 'confidence' => 80,
    ]]);
    $label = [
        'product_aliases' => ['wafer stick'],
        'package' => ['pieces' => 10, 'count_text' => '10 sticks', 'inner_unit_aliases' => ['stick']],
        'columns' => [[
            'heading_text' => 'Original', 'flavor' => null, 'flavor_aliases' => [], 'shared_flavors' => [],
            'basis_text' => 'Per bag (10 sticks)', 'basis_kind' => 'package',
            'basis_grams' => null, 'basis_pieces' => null, 'package_pieces' => 10,
            'package_count_text' => '10 sticks', 'inner_unit_aliases' => ['stick'],
            'nutrients' => ['calories' => 428, 'carbs' => 39.9, 'protein' => null, 'fat' => null, 'fiber' => null],
        ]],
    ];
    NutritionLabelReaderAgent::fake([$label]);

    actingAs($this->user)->post(route('snap-to-track.analyze'), [
        'photo' => UploadedFile::fake()->image('wafer.jpg'),
        'label_photo' => UploadedFile::fake()->image('nutrition.jpg'),
    ])->assertSessionHasNoErrors();

    $meal = HealthSyncSample::query()->where('user_id', $this->user->id)->orderBy('id')->firstOrFail();
    $item = $meal->metadata['snap_to_track']['items'][0];
    expect((float) $item['grams'])->toBe(7.3)
        ->and($item['portion'])->toBe('1 stick')
        ->and((float) $item['calories'])->toBe(42.8)
        ->and((float) $item['carbs'])->toBe(4.0)
        ->and((float) $item['fiber'])->toBe(1.0)
        ->and($item['label_nutrients'])->toBe(['calories', 'carbs'])
        ->and($meal->metadata['snap_to_track']['nutrition_label'])->toEqual($label);

    actingAs($this->user)->put(route('health-entries.update', $meal), [
        'log_type' => 'food', 'measured_at' => now()->toDateTimeString(),
        'items' => [[...$item, 'carbs' => 6, 'label_nutrients' => ['protein']]],
        'nutrition_label' => ['package' => ['pieces' => 999], 'columns' => []],
    ])->assertSessionHasNoErrors()->assertRedirect();

    actingAs($this->user)->get(route('health-entries.show', $meal))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('entry.food_analysis.nutrition_label.package.pieces', 10)
            ->where('entry.food_analysis.nutrition_label.columns.0.nutrients.carbs', 39.9)
            ->where('entry.food_analysis.items.0.carbs', 6)
            ->where('entry.food_analysis.items.0.label_nutrients', ['calories']));
});

it('returns a photo error and stores nothing when the analysis fails', function (): void {
    FoodPhotoAnalyzerAgent::fake(function (): void {
        throw new Exception('AI analysis failed');
    });

    actingAs($this->user)
        ->from(route('snap-to-track.index'))
        ->post(route('snap-to-track.analyze'), [
            'photo' => UploadedFile::fake()->image('meal.jpg'),
        ])
        ->assertRedirect(route('snap-to-track.index'))
        ->assertSessionHasErrors('photo');

    expect(AnalysisDraft::query()->count())->toBe(0);
});

it('validates the uploaded photo', function (array $payload, string $errorKey): void {
    actingAs($this->user)
        ->post(route('snap-to-track.analyze'), $payload)
        ->assertSessionHasErrors($errorKey);
})->with([
    'missing photo' => [[], 'photo'],
    'not an image' => [fn (): array => ['photo' => UploadedFile::fake()->create('meal.pdf', 100, 'application/pdf')], 'photo'],
    'oversized image' => [fn (): array => ['photo' => UploadedFile::fake()->image('meal.jpg')->size(11000)], 'photo'],
    'invalid nutrition label photo' => [fn (): array => ['photo' => UploadedFile::fake()->image('meal.jpg'), 'label_photo' => UploadedFile::fake()->create('label.pdf', 20, 'application/pdf')], 'label_photo'],
]);

it('blocks the scan and stores nothing when the AI allowance is used up', function (): void {
    enableBilling();
    AiUsage::factory()->create(['user_id' => $this->user->id, 'cost' => 0.50]);
    FoodPhotoAnalyzerAgent::fake(function (): void {
        throw new Exception('Analyzer must not run when the AI allowance is used up');
    });

    actingAs($this->user)->post(route('snap-to-track.analyze'), [
        'photo' => UploadedFile::fake()->image('meal.jpg'),
    ])->assertRedirect(route('snap-to-track.index'))
        ->assertSessionHasErrors('photo')
        ->assertInertiaFlash('analytics', [
            'name' => 'snap_to_track_limit_reached',
            'properties' => ['source' => 'authenticated_snap_to_track', 'gate' => 'credits', 'tier' => 'free'],
        ]);

    expect(AnalysisDraft::query()->count())->toBe(0);
});
