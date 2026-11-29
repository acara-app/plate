<?php

declare(strict_types=1);

use App\Ai\Agents\FoodPhotoAnalyzerAgent;
use App\Ai\Agents\NutritionLabelMatcherAgent;
use App\Ai\Agents\NutritionLabelReaderAgent;
use App\Http\Controllers\Api\V2\SnapToTrack\AnalyzeSnapToTrackPhotoController;
use App\Models\AiUsage;
use App\Models\AnalysisDraft;
use App\Models\MealPhoto;
use App\Models\SnapPhotoRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Cashier\Subscription;

covers(AnalyzeSnapToTrackPhotoController::class);

function apiSnapPhotoBase64(): string
{
    $file = UploadedFile::fake()->image('meal.jpg', 64, 64);

    return base64_encode((string) file_get_contents((string) $file->getRealPath()));
}

function apiSnapPhotoDataUrl(): string
{
    return 'data:image/jpeg;base64,'.apiSnapPhotoBase64();
}

function fakeApiSnapAnalysis(): void
{
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [
            ['name' => 'Avocado toast', 'match_name' => 'avocado toast', 'calories' => 320, 'protein' => 9, 'carbs' => 30, 'fat' => 19, 'portion' => '1 slice',
                'count' => 1, 'count_unit' => 'slice', 'count_kind' => 'part'],
        ],
        'total_calories' => 320,
        'total_protein' => 9,
        'total_carbs' => 30,
        'total_fat' => 19,
        'confidence' => 74,
    ]]);
}

beforeEach(function (): void {
    Storage::fake('s3');
    $this->user = User::factory()->create();
    $this->token = $this->user->createToken('mobile:test', ['chat:converse'])->plainTextToken;
});

it('requires authentication', function (): void {
    $this->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoDataUrl()])
        ->assertUnauthorized();
});

it('analyzes a data url photo into a claimed mobile draft', function (): void {
    fakeApiSnapAnalysis();

    $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoDataUrl()]);

    $response->assertOk()
        ->assertJsonStructure(['draft_token', 'expires_at', 'analysis' => ['items', 'total_calories', 'confidence']])
        ->assertJsonPath('analysis.total_calories', 320)
        ->assertJsonPath('analysis.confidence', 74)
        ->assertJsonPath('analysis.items.0.name', 'Avocado toast');

    $draft = AnalysisDraft::query()->sole();

    expect($draft->user_id)->toBe($this->user->id)
        ->and($draft->claimed_at)->not->toBeNull()
        ->and($draft->source->value)->toBe('mobile_snap_to_track')
        ->and($draft->payload['total_calories'])->toEqual(320)
        ->and($response->json('draft_token'))->toBeString()
        ->and($draft->token_hash)->toBe(AnalysisDraft::hashToken((string) $response->json('draft_token')))
        ->and($response->json('expires_at'))->not->toBeEmpty();
});

it('matches a pictured packaged roll after fixing its food-only grams and count', function (): void {
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [['name' => 'Braided bread twists', 'match_name' => 'bread twist', 'grams' => 75,
            'portion' => '2 twists', 'count' => 2, 'count_unit' => 'twist', 'count_kind' => 'whole', 'calories' => 210, 'carbs' => 40, 'protein' => 4, 'fat' => 5]],
        'total_calories' => 210, 'total_carbs' => 40, 'total_protein' => 4, 'total_fat' => 5, 'confidence' => 78,
    ]])->preventStrayPrompts();
    NutritionLabelReaderAgent::fake([[
        'product_aliases' => ['braided roll'], 'package' => ['pieces' => 8, 'count_text' => '8 rolls'],
        'columns' => [['flavor' => null, 'flavor_aliases' => [], 'basis_kind' => 'piece', 'basis_text' => 'per roll',
            'basis_grams' => null, 'basis_pieces' => 1, 'package_pieces' => null, 'package_count_text' => null,
            'inner_unit_aliases' => ['roll'], 'nutrients' => ['calories' => 90, 'carbs' => 14]]],
    ]])->preventStrayPrompts();
    NutritionLabelMatcherAgent::fake([['decisions' => [[
        'item_index' => 0, 'column_index' => 0, 'decision' => 'single_declaration', 'same_unit' => true,
        'food_evidence' => 'Two individually braided whole rolls.', 'label_evidence' => 'Braided bread rolls, per roll.',
    ]]]])->preventStrayPrompts();

    $this->withHeader('Authorization', 'Bearer '.$this->token)->postJson(route('api.v2.snap-to-track.analyze'), [
        'photo' => apiSnapPhotoBase64(), 'label_photo' => apiSnapPhotoBase64(),
    ])->assertOk()
        ->assertJsonPath('analysis.total_carbs', 28)
        ->assertJsonPath('analysis.total_calories', 180)
        ->assertJsonPath('analysis.items.0.grams', 75)
        ->assertJsonPath('analysis.items.0.portion', '2 twists');
    NutritionLabelMatcherAgent::assertPromptedTimes(1);
});

it('reads an optional separate label once per request and keeps its panel in the analysis draft', function (): void {
    fakeApiSnapAnalysis();
    $panel = [
        'product_aliases' => ['toast'],
        'package' => ['pieces' => 2, 'count_text' => '2 slices', 'inner_unit_aliases' => ['slice']],
        'columns' => [[
            'flavor' => null, 'flavor_aliases' => [], 'basis_text' => 'per pack (2 slices)', 'basis_kind' => 'package',
            'basis_grams' => null, 'basis_pieces' => null, 'package_pieces' => 2, 'package_count_text' => '2 slices',
            'inner_unit_aliases' => ['slice'], 'nutrients' => ['calories' => 400, 'carbs' => 40],
        ]],
    ];
    NutritionLabelReaderAgent::fake([$panel])->preventStrayPrompts();
    sellPhotoPlans();
    $this->withHeader('Authorization', 'Bearer '.$this->token)->withHeader('Idempotency-Key', (string) Str::uuid());
    $photo = apiSnapPhotoBase64();
    $label = apiSnapPhotoBase64();
    $body = ['photo' => $photo, 'label_photo' => $label];
    $this->postJson(route('api.v2.snap-to-track.analyze'), $body)->assertOk()
        ->assertJsonPath('analysis.total_carbs', 20)
        ->assertJsonPath('analysis.items.0.portion', '1 slice')
        ->assertJsonPath('analysis.nutrition_label.package.pieces', 2)
        ->assertJsonPath('analysis.items.0.label_nutrients', ['calories', 'carbs']);

    expect(AnalysisDraft::query()->sole()->payload['nutrition_label'])->toBe($panel);
    $this->postJson(route('api.v2.snap-to-track.analyze'), $body)->assertOk()->assertJsonPath('analysis.total_calories', 200);
    $this->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => $photo])->assertConflict();
    FoodPhotoAnalyzerAgent::assertPromptedTimes(1);
    NutritionLabelReaderAgent::assertPromptedTimes(1);
});

it('validates an attached label and returns the original estimate on a label reader failure', function (): void {
    fakeApiSnapAnalysis();
    Exceptions::fake();
    NutritionLabelReaderAgent::fake(function (): never {
        throw new RuntimeException('Label reader unavailable');
    });
    $this->withHeader('Authorization', 'Bearer '.$this->token);
    $photo = apiSnapPhotoBase64();
    $this->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => $photo, 'label_photo' => 'xx'])
        ->assertUnprocessable()->assertJsonValidationErrors('label_photo');
    $this->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => $photo, 'label_photo' => $photo])
        ->assertOk()->assertJsonPath('analysis.total_calories', 320)
        ->assertJsonMissingPath('analysis.nutrition_label')
        ->assertJsonMissingPath('analysis.items.0.label_nutrients');
    Exceptions::assertReported(RuntimeException::class);
});

it('reads the label only while the scan has time left', function (int $mealSeconds, ?int $readerTimeout, int $totalCarbs): void {
    $this->freezeTime();
    FoodPhotoAnalyzerAgent::fake(function () use ($mealSeconds): array {
        $this->travel($mealSeconds)->seconds();

        return ['items' => [['name' => 'Avocado toast', 'match_name' => 'avocado toast', 'calories' => 320, 'protein' => 9, 'carbs' => 30, 'fat' => 19, 'portion' => '1 slice',
            'count' => 1, 'count_unit' => 'slice', 'count_kind' => 'part']],
            'total_calories' => 320, 'total_protein' => 9, 'total_carbs' => 30, 'total_fat' => 19, 'confidence' => 74];
    });
    NutritionLabelReaderAgent::fake([[
        'product_aliases' => ['toast'], 'package' => ['pieces' => 2, 'count_text' => '2 slices', 'inner_unit_aliases' => ['slice']],
        'columns' => [['flavor' => null, 'flavor_aliases' => [], 'basis_text' => 'per pack (2 slices)', 'basis_kind' => 'package',
            'basis_grams' => null, 'basis_pieces' => null, 'package_pieces' => 2, 'package_count_text' => '2 slices',
            'inner_unit_aliases' => ['slice'], 'nutrients' => ['calories' => 400, 'carbs' => 40]]],
    ]]);

    $this->withHeader('Authorization', 'Bearer '.$this->token)->postJson(route('api.v2.snap-to-track.analyze'), [
        'photo' => apiSnapPhotoBase64(), 'label_photo' => apiSnapPhotoBase64(),
    ])->assertOk()->assertJsonPath('analysis.total_carbs', $totalCarbs);

    if ($readerTimeout === null) {
        NutritionLabelReaderAgent::assertNeverPrompted();
    } else {
        NutritionLabelReaderAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->timeout === $readerTimeout);
    }
})->with([
    'meal analysis leaves time for the label' => [20, 25, 20],
    'meal analysis uses up the label time' => [40, null, 30],
]);

it('applies the label values when the reader leaves out the package count', function (): void {
    fakeApiSnapAnalysis();
    NutritionLabelReaderAgent::fake([[
        'product_aliases' => ['toast'],
        'columns' => [['flavor' => null, 'flavor_aliases' => [], 'basis_text' => 'per slice', 'basis_kind' => 'piece',
            'basis_grams' => null, 'basis_pieces' => 1, 'package_pieces' => null, 'package_count_text' => null,
            'inner_unit_aliases' => ['slice'], 'nutrients' => ['calories' => 150, 'carbs' => 18]]],
    ]]);

    $this->withHeader('Authorization', 'Bearer '.$this->token)->postJson(route('api.v2.snap-to-track.analyze'), [
        'photo' => apiSnapPhotoBase64(), 'label_photo' => apiSnapPhotoBase64(),
    ])->assertOk()
        ->assertJsonPath('analysis.total_carbs', 18)
        ->assertJsonPath('analysis.items.0.label_nutrients', ['calories', 'carbs'])
        ->assertJsonPath('analysis.nutrition_label.package.pieces', null);
});

it('accepts a bare base64 payload without a data url prefix', function (): void {
    fakeApiSnapAnalysis();

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoBase64()])
        ->assertOk();

    expect(AnalysisDraft::query()->count())->toBe(1);
});

it('validates the photo payload', function (mixed $photo): void {
    $payload = $photo === null ? [] : ['photo' => $photo];

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->postJson(route('api.v2.snap-to-track.analyze'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo']);

    expect(AnalysisDraft::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'not base64' => ['@@@not-base64@@@'],
    'base64 of non-image bytes' => [fn (): string => base64_encode('this is definitely not an image')],
    'data url with no payload' => ['data:image/jpeg;base64,'],
]);

it('reports the failure and stores nothing when the analyzer throws', function (): void {
    FoodPhotoAnalyzerAgent::fake(function (): void {
        throw new Exception('AI analysis failed');
    });

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoDataUrl()])
        ->assertStatus(500)
        ->assertJsonPath('error', 'analysis_failed');

    expect(AnalysisDraft::query()->count())->toBe(0);
});

it('returns 402 with the allowance and stores nothing when the AI allowance is used up', function (): void {
    enableBilling();
    AiUsage::factory()->create(['user_id' => $this->user->id, 'cost' => 0.50]);
    FoodPhotoAnalyzerAgent::fake(function (): void {
        throw new Exception('Analyzer must not run when the AI allowance is used up');
    });

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoDataUrl()])
        ->assertStatus(402)
        ->assertJsonPath('error', 'usage_limit_exceeded')
        ->assertJsonPath('exhausted', true);

    expect(AnalysisDraft::query()->count())->toBe(0);
});

it('localizes the analysis using the Accept-Language header over the account locale', function (): void {
    fakeApiSnapAnalysis();

    $this->user->update(['locale' => 'en']);

    $agent = new FoodPhotoAnalyzerAgent();
    app()->instance(FoodPhotoAnalyzerAgent::class, $agent);

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->withHeader('Accept-Language', 'mn')
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoDataUrl()])
        ->assertOk();

    FoodPhotoAnalyzerAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->agent->instructions(), 'Монгол'));
});

it('falls back to the account locale when the requested language is unsupported', function (): void {
    fakeApiSnapAnalysis();

    $this->user->update(['locale' => 'mn']);

    $agent = new FoodPhotoAnalyzerAgent();
    app()->instance(FoodPhotoAnalyzerAgent::class, $agent);

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->withHeader('Accept-Language', 'de-DE,de;q=0.9')
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoDataUrl()])
        ->assertOk();

    FoodPhotoAnalyzerAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->agent->instructions(), 'Монгол'));
});

it('matches a regional Accept-Language tag to its base language', function (): void {
    fakeApiSnapAnalysis();

    $this->user->update(['locale' => 'en']);

    $agent = new FoodPhotoAnalyzerAgent();
    app()->instance(FoodPhotoAnalyzerAgent::class, $agent);

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->withHeader('Accept-Language', 'fr-CA,fr;q=0.9')
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => apiSnapPhotoDataUrl()])
        ->assertOk();

    FoodPhotoAnalyzerAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->agent->instructions(), 'Français'));
});

it('keeps the photo privately so the logged meal shows it', function (): void {
    fakeApiSnapAnalysis();
    $photo = base64_encode((string) UploadedFile::fake()->image('meal.jpg', 2000, 1500)->get());

    $token = $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => 'data:image/jpeg;base64,'.$photo])
        ->assertOk()
        ->json('draft_token');

    $stored = MealPhoto::query()->sole();
    $size = getimagesizefromstring((string) Storage::disk('s3')->get($stored->path));

    expect($stored->user_id)->toBe($this->user->id)
        ->and($stored->analysis_draft_id)->toBe(AnalysisDraft::query()->sole()->id)
        ->and($stored->health_group_id)->toBeNull()
        ->and([$size[0], $size[1], $size['mime']])->toBe([1280, 960, 'image/jpeg']);

    $groupId = $this->postJson(route('api.v2.snap-to-track.meal', ['draft' => $token]), [
        'items' => [['name' => 'Avocado toast', 'portion' => '1 slice', 'calories' => 320, 'protein' => 9, 'carbs' => 30, 'fat' => 19, 'provenance' => 'model']],
        'measured_at' => now()->toIso8601String(),
    ])->assertCreated()->json('group_id');

    expect($stored->refresh()->health_group_id)->toBe($groupId);

    $this->getJson(route('api.v2.health-entries.index'))
        ->assertOk()
        ->assertJsonPath('entries.0.photo_url', '/api/v2/health-entries/'.$groupId.'/photo');

    $this->get(route('api.v2.health-entries.photo', ['group' => $groupId]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
});

it('answers a retried scan with the first result instead of scanning the photo again', function (bool $paying): void {
    sellPhotoPlans();
    if ($paying) {
        Subscription::factory()->for($this->user)->active()->withPrice('price_starter')->create();
    }

    fakeApiSnapAnalysis();
    $photo = apiSnapPhotoDataUrl();
    $this->withHeader('Authorization', 'Bearer '.$this->token)->withHeader('Idempotency-Key', (string) Str::uuid());

    $first = $this->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => $photo])->assertOk();

    $this->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => $photo])
        ->assertOk()
        ->assertJsonPath('analysis', $first->json('analysis'))
        ->assertJsonPath('photoAllowance', $first->json('photoAllowance'));

    FoodPhotoAnalyzerAgent::assertPromptedTimes(1);
})->with(['free trial' => false, 'paying member' => true]);

it('asks a retry to wait while the first scan of the photo is still running', function (): void {
    sellPhotoPlans();
    Subscription::factory()->for($this->user)->active()->withPrice('price_starter')->create();
    FoodPhotoAnalyzerAgent::fake();
    $photo = apiSnapPhotoBase64();
    $key = (string) Str::uuid();
    SnapPhotoRequest::factory()->create([
        'period_id' => null, 'subject' => "user:{$this->user->id}", 'request_key' => $key,
        'fingerprint' => hash('sha256', $photo), 'guest_id' => null, 'source' => 'mobile_snap_to_track',
    ]);

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->withHeader('Idempotency-Key', $key)
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => $photo])
        ->assertConflict()
        ->assertHeader('Retry-After', '5')
        ->assertJsonPath('error', 'This photo is still being analyzed.');

    FoodPhotoAnalyzerAgent::assertNeverPrompted();
    expect(AnalysisDraft::query()->count())->toBe(0);
});

it('still returns the analysis when the photo cannot be kept', function (): void {
    Exceptions::fake();
    fakeApiSnapAnalysis();
    $unreadableGif = 'GIF89a'.pack('vv', 10, 10)."\0\0\0";

    $this->withHeader('Authorization', 'Bearer '.$this->token)
        ->postJson(route('api.v2.snap-to-track.analyze'), ['photo' => base64_encode($unreadableGif)])
        ->assertOk()
        ->assertJsonPath('analysis.total_calories', 320);

    expect(MealPhoto::query()->count())->toBe(0);
    Exceptions::assertReported(RuntimeException::class);
});
