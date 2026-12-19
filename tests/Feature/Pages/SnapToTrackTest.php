<?php

declare(strict_types=1);

use App\Ai\Agents\FoodPhotoAnalyzerAgent;
use App\Ai\Agents\NutritionLabelReaderAgent;
use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Data\Billing\PhotoAnalysisContext;
use App\Data\Billing\PhotoEntitlement;
use App\Data\Billing\PhotoModel;
use App\Data\Billing\PhotoOffer;
use App\Data\FoodAnalysisData;
use App\Enums\AnalysisDraftSource;
use App\Enums\PhotoAnalysisFailure;
use App\Enums\PhotoAnalysisStatus;
use App\Jobs\ProcessPhotoAnalysis;
use App\Models\AnalysisDraft;
use App\Models\MealPhoto;
use App\Models\MealPhotoSample;
use App\Models\PhotoAnalysisRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Laravel\Ai\Classification;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Responses\Data\BooleanAnswer;
use Laravel\Ai\Responses\Data\ChoiceAnswer;
use Laravel\Ai\Responses\Data\ScoreAnswer;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use RyanChandler\LaravelCloudflareTurnstile\Contracts\ClientInterface;
use RyanChandler\LaravelCloudflareTurnstile\Facades\Turnstile;

function fakeTurnstileForSnapToTrack(bool $success = true): void
{
    if ($success) {
        Turnstile::fake();
    } else {
        Turnstile::fake()->fail();
    }
}

function verifiedTurnstileTokenForSnapToTrack(): string
{
    $token = ClientInterface::RESPONSE_DUMMY_TOKEN;

    Cache::put('snap-to-track-turnstile:'.sha1($token).':127.0.0.1', true, now()->addMinutes(10));

    return $token;
}

function analyzePhotoForSnapToTrack(array $analysis, string $fileName = 'food.jpg'): Testable
{
    fakeTurnstileForSnapToTrack();

    FoodPhotoAnalyzerAgent::fake([$analysis]);
    Queue::fake([ProcessPhotoAnalysis::class]);

    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image($fileName))
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze');

    return finishQueuedSnapAnalysis($component);
}

function finishQueuedSnapAnalysis(Testable $component): Testable
{
    Queue::assertPushed(ProcessPhotoAnalysis::class, 1);
    app()->call([new ProcessPhotoAnalysis(PhotoAnalysisRequest::query()->latest('id')->firstOrFail()->id), 'handle']);

    return $component->call('refreshAnalysis');
}

function finishDirectUploadForSnapToTrack(Testable $component, UploadedFile $photo): string
{
    Storage::fake(FileUploadConfiguration::disk());

    $path = (string) FileUploadConfiguration::storeTemporaryFile($photo, FileUploadConfiguration::disk());

    $component->call('_finishUpload', 'photo', [TemporaryUploadedFile::signPath(basename($path))], false);

    return $path;
}

function acceptLabelUploadForSnapToTrack(Testable $component, UploadedFile $label): Testable
{
    $component->set('labelUpload', $label);

    return $component
        ->call('acceptLabelUpload', $component->get('labelUpload')->getFilename())
        ->assertReturned(fn (mixed $accepted): bool => $accepted === true);
}

function rotatedJpegForSnapToTrack(int $width, int $height): UploadedFile
{
    $jpeg = UploadedFile::fake()->image('meal.jpg', $width, $height)->getContent();
    $tiffOrientationSix = "MM\x00\x2A\x00\x00\x00\x08\x00\x01\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00\x00\x00\x00\x00";
    $exifSegment = "\xFF\xE1".pack('n', mb_strlen($tiffOrientationSix, '8bit') + 8)."Exif\x00\x00".$tiffOrientationSix;

    return UploadedFile::fake()->createWithContent('meal.jpg', mb_substr($jpeg, 0, 2, '8bit').$exifSegment.mb_substr($jpeg, 2, null, '8bit'));
}

beforeEach(function (): void {
    RateLimiter::clear('snap-to-track:127.0.0.1');
    RateLimiter::clear('snap-to-track-upload:127.0.0.1');
    Cache::forget('snap-to-track-turnstile:'.sha1(ClientInterface::RESPONSE_DUMMY_TOKEN).':127.0.0.1');
});

it('renders the snap to track page', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertStatus(200)
        ->assertSee('Snap. See your macros.')
        ->assertSee('Free AI photo calorie & macro counter')
        ->assertSee('An AI food scanner for every plate')
        ->assertSee('A free photo calorie counter app, without the download');
});

it('fills the whole phone screen while other tool pages keep their layout', function (): void {
    $this->get(route('snap-to-track'))->assertOk()->assertSeeHtml('viewport-fit=cover')->assertSeeHtml('api.js?render=explicit');

    $this->get(route('tools.index'))->assertOk()->assertDontSeeHtml('viewport-fit=cover');
});

it('lets visitors pick a photo before the security check finishes', function (): void {
    $html = Livewire::test('pages::snap-to-track')
        ->assertSet('turnstileToken', null)
        ->html();

    expect(Str::match('/<input[^>]*id="photo-upload"[^>]*>/', $html))
        ->not->toBeEmpty()
        ->not->toContain('disabled');
});

it('shows upload area when no photo is selected', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSeeInOrder(['Tap to take photo or upload', 'JPG, PNG up to 10MB', 'Take photo', 'Choose photo']);
});

it('opens the meal scanner from the photo area with a phone camera fallback', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSeeHtml('x-data="snapScanner"')
        ->assertSeeHtml("x-on:click=\"\$dispatch('snap-scanner-open')\"")
        ->assertSee("Show all of your meal in the frame — hidden items can't be counted.")
        ->assertSeeHtml('capture="environment"');
});

it('validates photo is required', function (): void {
    fakeTurnstileForSnapToTrack();

    Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->call('analyze')
        ->assertHasErrors(['photo' => 'required'])
        ->assertNotDispatched('snap-analysis-requested');
});

it('validates photo max size', function (): void {
    fakeTurnstileForSnapToTrack();

    $file = UploadedFile::fake()->image('large-image.jpg')->size(11000);

    Livewire::test('pages::snap-to-track')
        ->set('photo', $file)
        ->set('turnstileToken', Turnstile::dummy())
        ->call('analyze')
        ->assertHasErrors(['photo']);
});

it('previews JPG, PNG and WebP photos and sends them to the AI as JPEG', function (string $fileName): void {
    fakeTurnstileForSnapToTrack();
    FoodPhotoAnalyzerAgent::fake([saveMealAnalysisFixture()]);
    Queue::fake([ProcessPhotoAnalysis::class]);

    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image($fileName))
        ->assertHasNoErrors('photo')
        ->assertSee('Food photo preview')
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze')
        ->assertNoRedirect();

    finishQueuedSnapAnalysis($component)->assertRedirect(route('snap-to-track.result'));

    FoodPhotoAnalyzerAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->attachments->sole()->mimeType() === 'image/jpeg');
})->with([
    'JPG' => 'meal.jpg',
    'PNG' => 'meal.png',
    'WebP' => 'meal.webp',
]);

it('shrinks large photos to 1024 pixels before analysis and keeps them upright', function (UploadedFile $photo, array $size): void {
    fakeTurnstileForSnapToTrack();
    FoodPhotoAnalyzerAgent::fake([saveMealAnalysisFixture()]);
    Queue::fake([ProcessPhotoAnalysis::class]);

    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', $photo)
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze');

    finishQueuedSnapAnalysis($component)->assertRedirect(route('snap-to-track.result'));

    FoodPhotoAnalyzerAgent::assertPrompted(function (AgentPrompt $prompt) use ($size): bool {
        $attachment = $prompt->attachments->sole();

        return $attachment->mimeType() === 'image/jpeg'
            && array_slice((array) getimagesizefromstring($attachment->content()), 0, 2) === $size;
    });
})->with([
    'landscape photo' => [fn (): UploadedFile => UploadedFile::fake()->image('meal.jpg', 2000, 1500), [1024, 768]],
    'photo the camera marked as rotated' => [fn (): UploadedFile => rotatedJpegForSnapToTrack(2000, 1500), [768, 1024]],
]);

it('queues full-size photos at 2048 pixels so the background scan never decodes the original', function (UploadedFile $photo, array $size): void {
    fakeTurnstileForSnapToTrack();
    Queue::fake([ProcessPhotoAnalysis::class]);

    Livewire::test('pages::snap-to-track')
        ->set('photo', $photo)
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze')
        ->assertDispatched('snap-analysis-requested', requestId: PhotoAnalysisRequest::query()->sole()->request_id, retry: false);

    $queuedPhoto = (string) base64_decode((string) PhotoAnalysisRequest::query()->sole()->image_base64, true);

    expect(array_slice((array) getimagesizefromstring($queuedPhoto), 0, 2))->toBe($size);
})->with([
    'full-size photo' => [fn (): UploadedFile => UploadedFile::fake()->image('meal.jpg', 3000, 2250), [2048, 1536]],
    'full-size photo the camera marked as rotated' => [fn (): UploadedFile => rotatedJpegForSnapToTrack(3000, 2250), [1536, 2048]],
    'photo already within 2048 pixels' => [fn (): UploadedFile => UploadedFile::fake()->image('meal.png', 2000, 1500), [2000, 1500]],
]);

it('analyzes a photo it cannot redraw exactly as uploaded', function (): void {
    $truncatedPng = mb_substr(UploadedFile::fake()->image('meal.png', 2000, 1500)->getContent(), 0, 33, '8bit');
    fakeTurnstileForSnapToTrack();
    FoodPhotoAnalyzerAgent::fake([saveMealAnalysisFixture()]);
    Queue::fake([ProcessPhotoAnalysis::class]);

    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->createWithContent('meal.png', $truncatedPng))
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze');

    finishQueuedSnapAnalysis($component)->assertRedirect(route('snap-to-track.result'));

    FoodPhotoAnalyzerAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->attachments->sole()->content() === $truncatedPng);
});

it('asks for a JPG or PNG when an uploaded photo format cannot be analyzed', function (string $fileName, string $mimeType): void {
    $component = Livewire::test('pages::snap-to-track');

    $path = finishDirectUploadForSnapToTrack($component, UploadedFile::fake()->create($fileName, 120, $mimeType));

    $component
        ->assertOk()
        ->assertSet('photo', null)
        ->assertHasErrors(['photo' => 'mimes'])
        ->assertSee('We can’t read this photo format. Please use a JPG or PNG photo.')
        ->assertSee('Tap to take photo or upload');

    expect(FileUploadConfiguration::storage()->exists($path))->toBeFalse();
})->with([
    'AVIF' => ['meal.avif', 'image/avif'],
    'HEIC' => ['meal.heic', 'image/heic'],
    'HEIF' => ['meal.heif', 'image/heif'],
]);

it('shows a helpful HEIC error from the real temporary upload endpoint', function (): void {
    fakeTurnstileForSnapToTrack();
    Storage::fake(FileUploadConfiguration::disk());

    $component = Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->call('_startUpload', 'photo', [['name' => 'meal.heic', 'size' => filesize(base_path('tests/Fixtures/meal.heic')), 'type' => 'image/heic']], false);

    $response = $this->post(URL::temporarySignedRoute('livewire.upload-file', now()->addMinutes(5)), [
        'files' => [new UploadedFile(base_path('tests/Fixtures/meal.heic'), 'meal.heic', 'image/heic', test: true)],
    ], ['Accept' => 'application/json']);

    $response->assertUnprocessable()
        ->assertInvalid(['files.0' => 'We can’t read this photo format. Please use a JPG or PNG photo.']);

    $component->call('_uploadErrored', 'photo', $response->getContent(), false)
        ->assertSet('photo', null)
        ->assertHasErrors('photo')
        ->assertSee('We can’t read this photo format. Please use a JPG or PNG photo.')
        ->assertDontSee('The photo field must be a file of type:');

    expect(FileUploadConfiguration::storage()->allFiles())->toBeEmpty();
});

it('asks for a JPG or PNG when a photo labelled as JPG is not really an image', function (): void {
    fakeTurnstileForSnapToTrack();
    FoodPhotoAnalyzerAgent::fake([saveMealAnalysisFixture()]);

    $component = Livewire::test('pages::snap-to-track');

    finishDirectUploadForSnapToTrack($component, UploadedFile::fake()->createWithContent('meal.jpg', 'not a photo'));

    $component
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze')
        ->assertHasErrors(['photo'])
        ->assertSet('photo', null)
        ->assertSee('We can’t read this photo format. Please use a JPG or PNG photo.')
        ->assertNoRedirect();

    FoodPhotoAnalyzerAgent::assertNeverPrompted();
});

it('shows analyze button after photo is uploaded', function (): void {
    $file = UploadedFile::fake()->image('food.jpg');

    Livewire::test('pages::snap-to-track')
        ->set('photo', $file)
        ->assertSee('Analyze Food')
        ->assertDontSee('Tap to take photo or upload');
});

it('accepts an optional package label with the verified meal and shows printed values alongside the estimated portion', function (): void {
    fakeTurnstileForSnapToTrack();
    Queue::fake([ProcessPhotoAnalysis::class]);
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [['name' => 'Rice cracker', 'match_name' => 'rice cracker', 'portion' => '1 cracker', 'grams' => 5,
            'count' => 1, 'count_unit' => 'cracker', 'count_kind' => 'whole', 'calories' => 24, 'carbs' => 4, 'protein' => 0.5, 'fat' => 1]],
        'total_calories' => 24, 'total_carbs' => 4, 'total_protein' => 0.5, 'total_fat' => 1, 'confidence' => 80,
    ]]);
    NutritionLabelReaderAgent::fake([[
        'product_aliases' => ['rice cracker'],
        'package' => ['pieces' => 10, 'count_text' => '10 crackers', 'inner_unit_aliases' => ['cracker']],
        'columns' => [[
            'heading_text' => 'Original', 'flavor' => null, 'flavor_aliases' => [], 'shared_flavors' => [],
            'basis_kind' => 'package', 'basis_text' => 'Per bag (10 crackers)', 'basis_pieces' => null, 'basis_grams' => null,
            'package_pieces' => 10, 'package_count_text' => '10 crackers', 'inner_unit_aliases' => ['cracker'],
            'nutrients' => ['calories' => 200, 'carbs' => 30, 'fat' => null, 'protein' => null, 'fiber' => null],
        ]],
    ]]);
    $fileInfo = [['name' => 'photo.jpg', 'size' => 1024, 'type' => 'image/jpeg']];
    $label = UploadedFile::fake()->image('package.jpg', 40, 60);
    $component = Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->call('_startUpload', 'photo', $fileInfo, false)
        ->set('photo', UploadedFile::fake()->image('crackers.jpg'))
        ->assertSee('Nutrition label photo (optional)')
        ->set('labelUpload', $label)
        ->assertSet('labelPhoto', null);
    $candidate = $component->get('labelUpload');
    expect($candidate)->toBeInstanceOf(TemporaryUploadedFile::class);

    $component
        ->call('acceptLabelUpload', 'another-label.jpg')
        ->assertReturned(fn (mixed $accepted): bool => $accepted === false)
        ->assertSet('labelPhoto', null)
        ->call('acceptLabelUpload', $candidate->getFilename())
        ->assertReturned(fn (mixed $accepted): bool => $accepted === true)
        ->assertSet('labelUpload', null)
        ->assertSeeHtml('aria-label="Retake label photo"')
        ->call('analyze')
        ->assertHasNoErrors()
        ->assertSet('labelPhoto', null);

    $request = PhotoAnalysisRequest::query()->sole();
    expect($request->label_image_base64)->toBe(base64_encode($label->getContent()))
        ->and($request->toArray())->not->toHaveKey('label_image_base64');

    finishQueuedSnapAnalysis($component)->assertRedirect(route('snap-to-track.result'));
    expect($request->refresh()->label_image_base64)->toBeNull();

    Livewire::test('pages::snap-to-track-result')
        ->assertSet('analysis.items.0.portion', '1 cracker')
        ->assertSet('analysis.items.0.grams', 5)
        ->assertSet('analysis.total_carbs', 3)
        ->assertSet('analysis.total_calories', 20)
        ->assertSee('From the label: Calories, Carbs')
        ->assertSee('Pieces per package: 10')
        ->assertSee('Per bag (10 crackers)')
        ->assertSee('200 kcal');
});

it('keeps the accepted label and the meal when a replacement label is unreadable', function (): void {
    Queue::fake([ProcessPhotoAnalysis::class]);
    $label = UploadedFile::fake()->image('package.jpg', 40, 60);

    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image('meal.jpg'))
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack());

    acceptLabelUploadForSnapToTrack($component, $label)
        ->set('labelUpload', UploadedFile::fake()->createWithContent('broken.jpg', "\xff\xd8\xff\xe0JFIF"))
        ->assertHasErrors('labelPhoto')
        ->assertSet('labelUpload', null)
        ->assertSee('Food photo preview')
        ->call('analyze')
        ->assertHasNoErrors();

    expect(PhotoAnalysisRequest::query()->sole()->label_image_base64)->toBe(base64_encode($label->getContent()));
});

it('ignores a replacement label that finishes uploading after it was cancelled', function (): void {
    Queue::fake([ProcessPhotoAnalysis::class]);
    $label = UploadedFile::fake()->image('package.jpg', 40, 60);
    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image('meal.jpg'))
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack());
    acceptLabelUploadForSnapToTrack($component, $label);
    $late = (string) FileUploadConfiguration::storeTemporaryFile(UploadedFile::fake()->image('late.jpg', 60, 40), FileUploadConfiguration::disk());

    $component
        ->call('_startUpload', 'labelUpload', [['name' => 'late.jpg', 'size' => 1024, 'type' => 'image/jpeg']], false)
        ->call('cancelLabelUpload')
        ->call('_finishUpload', 'labelUpload', [TemporaryUploadedFile::signPath(basename($late))], false)
        ->assertSet('labelUpload', null)
        ->call('analyze')
        ->assertHasNoErrors();

    expect(PhotoAnalysisRequest::query()->sole()->label_image_base64)->toBe(base64_encode($label->getContent()));
});

it('keeps the accepted label when a replacement is cancelled after its upload finishes', function (): void {
    Queue::fake([ProcessPhotoAnalysis::class]);
    $label = UploadedFile::fake()->image('package.jpg', 40, 60);
    $replacement = UploadedFile::fake()->image('replacement.jpg', 60, 40);
    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image('meal.jpg'))
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack());
    acceptLabelUploadForSnapToTrack($component, $label);
    $path = (string) FileUploadConfiguration::storeTemporaryFile($replacement, FileUploadConfiguration::disk());

    $component
        ->call('_startUpload', 'labelUpload', [['name' => 'replacement.jpg', 'size' => 1024, 'type' => 'image/jpeg']], false)
        ->call('_finishUpload', 'labelUpload', [TemporaryUploadedFile::signPath(basename($path))], false)
        ->assertSet('labelUpload', fn (?TemporaryUploadedFile $candidate): bool => $candidate?->getFilename() === basename($path))
        ->call('cancelLabelUpload')
        ->assertSet('awaitingLabelUpload', false)
        ->assertSet('labelUpload', null)
        ->call('acceptLabelUpload', basename($path))
        ->assertReturned(fn (mixed $accepted): bool => $accepted === false)
        ->call('analyze')
        ->assertHasNoErrors();

    Storage::disk(FileUploadConfiguration::disk())->assertMissing($path);
    expect(PhotoAnalysisRequest::query()->sole()->label_image_base64)->toBe(base64_encode($label->getContent()));
});

it('clears the photo and reloads verification for the next upload', function (): void {
    $file = UploadedFile::fake()->image('food.jpg');

    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', $file);

    $photo = $component->instance()->photo;

    expect($photo)
        ->toBeInstanceOf(TemporaryUploadedFile::class)
        ->and(file_exists($photo->getRealPath()))->toBeTrue();

    $component
        ->call('clearPhoto')
        ->assertRedirect(route('snap-to-track'))
        ->assertSet('photo', null)
        ->assertSet('error', null);

    expect(file_exists($photo->getRealPath()))->toBeFalse();
});

it('keeps a guest photo only when they tick the box and it passes the check', function (bool $keep, float $face, int $kept): void {
    Storage::fake('s3');
    fakeTurnstileForSnapToTrack();
    FoodPhotoAnalyzerAgent::fake([saveMealAnalysisFixture()]);
    Classification::fake([[
        'subject' => new ChoiceAnswer('food', ['food' => 0.97, 'other' => 0.03]),
        'face' => new BooleanAnswer($face),
        'personal_details' => new BooleanAnswer(0.01),
        'image_quality' => new ScoreAnswer(2.8, [0.0, 0.0, 0.2, 0.8], []),
    ]]);
    Queue::fake([ProcessPhotoAnalysis::class]);

    finishQueuedSnapAnalysis(Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image('food.jpg'))
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->set('keepPhoto', $keep)
        ->call('analyze'));

    expect(MealPhotoSample::query()->whereNull('user_id')->count())->toBe($kept)
        ->and(Storage::disk('s3')->allFiles(MealPhotoSample::PUBLIC_DIRECTORY))->toHaveCount($kept);
})->with([
    'ticked, clear meal' => [true, 0.01, 1],
    'not ticked' => [false, 0.01, 0],
    'ticked, shows a face' => [true, 0.9, 0],
]);

it('sends a guest to the result page with their analysis kept in a guest draft', function (): void {
    Storage::fake('s3');

    $component = analyzePhotoForSnapToTrack([
        'items' => [
            ['name' => 'Grilled Chicken', 'calories' => 165, 'protein' => 31, 'carbs' => 0, 'fat' => 3.6, 'portion' => '100g'],
        ],
        'total_calories' => 165,
        'total_protein' => 31,
        'total_carbs' => 0,
        'total_fat' => 3.6,
        'confidence' => 85,
    ])
        ->assertRedirect(route('snap-to-track.result'))
        ->assertSet('photo', null);

    $draft = AnalysisDraft::query()->sole();

    expect($draft->user_id)->toBeNull()
        ->and($draft->source)->toBe(AnalysisDraftSource::PublicSnapToTrack)
        ->and($draft->payload['total_calories'])->toEqual(165)
        ->and($draft->payload['confidence'])->toBe(85)
        ->and(AnalysisDraft::hashToken(session('snap_to_track.result.draft')))->toBe($draft->token_hash)
        ->and(session('snap_to_track.result.request_id'))->toBe($component->instance()->analysisRequestId)
        ->and(MealPhoto::query()->count())->toBe(0)
        ->and(Storage::disk('s3')->allFiles())->toBe([], 'The upload disk should contain no files.');
});

it('keeps every detected item in the guest draft', function (): void {
    analyzePhotoForSnapToTrack([
        'items' => [
            ['name' => 'Rice', 'calories' => 130, 'protein' => 2.7, 'carbs' => 28, 'fat' => 0.3, 'portion' => '100g'],
            ['name' => 'Chicken', 'calories' => 165, 'protein' => 31, 'carbs' => 0, 'fat' => 3.6, 'portion' => '100g'],
        ],
        'total_calories' => 295,
        'total_protein' => 33.7,
        'total_carbs' => 28,
        'total_fat' => 3.9,
        'confidence' => 90,
    ])->assertRedirect(route('snap-to-track.result'));

    expect(array_column(AnalysisDraft::query()->sole()->payload['items'], 'name'))->toBe(['Rice', 'Chicken']);
});

it('sends a signed-in member straight to saving the claimed draft', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $component = analyzePhotoForSnapToTrack(saveMealAnalysisFixture())->assertRedirect();

    $draft = AnalysisDraft::query()->sole();
    $token = Str::afterLast($component->effects['redirect'], '/save/');

    expect($component->effects['redirect'])->toBe(route('snap-to-track.save', ['draft' => $token]))
        ->and(AnalysisDraft::hashToken($token))->toBe($draft->token_hash)
        ->and($draft->user_id)->toBe($user->id)
        ->and($draft->claimed_at)->not->toBeNull()
        ->and(session('snap_to_track.result'))->toBeNull();
});

it('keeps a signed-in member photo with the meal they log from the public tool', function (): void {
    Storage::fake('s3');
    $user = User::factory()->create();
    $this->actingAs($user);

    $component = analyzePhotoForSnapToTrack(saveMealAnalysisFixture())->assertRedirect();

    $draft = AnalysisDraft::query()->sole();
    $photo = MealPhoto::query()->sole();

    expect($photo->user_id)->toBe($user->id)
        ->and($photo->analysis_draft_id)->toBe($draft->id);
    Storage::disk('s3')->assertExists($photo->path);

    $this->get($component->effects['redirect'])->assertRedirect();

    $groupId = (string) $draft->refresh()->health_group_id;

    expect($photo->refresh()->health_group_id)->toBe($groupId);
    $this->get(route('health-entries.index'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('entries.0.photo_url', route('health-entries.photo', ['group' => $groupId], absolute: false)));
});

it('displays error when analysis fails', function (): void {
    fakeTurnstileForSnapToTrack();

    FoodPhotoAnalyzerAgent::fake(function (): void {
        throw new Exception('AI analysis failed');
    });
    Queue::fake([ProcessPhotoAnalysis::class]);

    $file = UploadedFile::fake()->image('food.jpg');

    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', $file);

    $photo = $component->instance()->photo;

    expect($photo)
        ->toBeInstanceOf(TemporaryUploadedFile::class)
        ->and(file_exists($photo->getRealPath()))->toBeTrue();

    $component
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze')
        ->assertSet('loading', true);

    Queue::assertPushed(ProcessPhotoAnalysis::class, 1);
    expect(fn () => app()->call([new ProcessPhotoAnalysis(PhotoAnalysisRequest::query()->sole()->id), 'handle']))
        ->toThrow(Exception::class, 'AI analysis failed');

    $component->call('refreshAnalysis')
        ->assertSet('canRetryAnalysis', true)
        ->assertSet('photo', null)
        ->assertNoRedirect();

    expect(AnalysisDraft::query()->count())->toBe(0);

    expect(file_exists($photo->getRealPath()))->toBeFalse();
});

it('shows tips for best results when no photo is selected', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('Tips for best results')
        ->assertSee('Take photo in good lighting')
        ->assertSee('Make sure all food is visible');
});

it('shows disclaimer about AI estimates', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('Disclaimer')
        ->assertSee('These are AI estimates');
});

it('shows faq section', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('Frequently Asked Questions')
        ->assertSee('How does the AI food photo analyzer work?')
        ->assertSee('How accurate are calorie estimates from food photos?')
        ->assertSee('Is there a free photo calorie counter app?')
        ->assertSee('Is my food photo kept private?')
        ->assertSeeHtmlInOrder([
            'Is there a free AI calorie counter?',
            'Can I run a free calorie tracker on my own computer?',
            'AI providers may charge for photo scans.',
            'href="'.route('self-host').'"',
            'Acara Plate self-hosting guide',
            'Can AI identify food from a picture?',
        ]);
});

it('renders the seo definition block', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('What is Snap to Track?')
        ->assertSee('is a free AI food photo analyzer that estimates calories and macros (protein, carbs, and fat)');
});

it('renders authority and freshness signals', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('AI vision analysis')
        ->assertSee('Informed by standard nutrition references')
        ->assertSee('These are AI estimates, not database lookups.')
        ->assertSee('Last updated:');
});

it('keeps the visitor on the tool when no food is detected', function (): void {
    sellPhotoPlans();

    analyzePhotoForSnapToTrack([
        'items' => [],
        'total_calories' => 0,
        'total_protein' => 0,
        'total_carbs' => 0,
        'total_fat' => 0,
        'confidence' => 0,
    ], 'empty.jpg')
        ->assertNoRedirect()
        ->assertSet('error', 'No food items were detected. Try a clearer photo with better lighting.')
        ->assertSee('No food items were detected')
        ->assertSee('2 free scans · No signup · No card')
        ->assertDontSee('Get 15 scans');

    expect(AnalysisDraft::query()->count())->toBe(0)
        ->and(session('snap_to_track.result'))->toBeNull();
});

it('validates turnstile token is required in testing environment', function (): void {
    fakeTurnstileForSnapToTrack();

    $file = UploadedFile::fake()->image('food.jpg');

    Livewire::test('pages::snap-to-track')
        ->set('photo', $file)
        ->call('analyze')
        ->assertHasErrors(['turnstileToken' => 'required']);
});

it('validates turnstile token before generating a temporary upload URL', function (): void {
    fakeTurnstileForSnapToTrack(success: false);

    Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->call('_startUpload', 'photo', [['name' => 'food.jpg', 'size' => 1024, 'type' => 'image/jpeg']], false)
        ->assertHasErrors(['turnstileToken'])
        ->assertDispatched('upload:errored', name: 'photo');
});

it('blocks temporary upload URL generation once the upload limit is exhausted', function (): void {
    fakeTurnstileForSnapToTrack();

    RateLimiter::hit('snap-to-track-upload:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track-upload:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track-upload:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track-upload:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track-upload:127.0.0.1', 3600);

    Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->call('_startUpload', 'photo', [['name' => 'food.jpg', 'size' => 1024, 'type' => 'image/jpeg']], false)
        ->assertHasErrors(['photo'])
        ->assertDispatched('upload:errored', name: 'photo');
});

it('requires verification for label uploads and lets a verified meal proceed when the label upload limit is reached', function (): void {
    $fileInfo = [['name' => 'label.jpg', 'size' => 1024, 'type' => 'image/jpeg']];
    $component = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image('meal.jpg'))
        ->call('_startUpload', 'labelUpload', $fileInfo, false)
        ->assertHasErrors(['turnstileToken'])
        ->assertDispatched('upload:errored', name: 'labelUpload');
    foreach (range(1, 5) as $attempt) {
        RateLimiter::hit('snap-to-track-upload:127.0.0.1', 3600);
    }

    Queue::fake([ProcessPhotoAnalysis::class]);
    $component->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('_startUpload', 'labelUpload', $fileInfo, false)
        ->assertHasErrors('labelPhoto')
        ->assertNotDispatched('upload:generatedSignedUrl')
        ->call('analyze')
        ->assertHasNoErrors();
    Queue::assertPushed(ProcessPhotoAnalysis::class, 1);
    expect(PhotoAnalysisRequest::query()->sole()->label_image_base64)->toBeNull();
});

it('keeps a verified meal usable for its label and analysis after the verification token refreshes', function (): void {
    fakeTurnstileForSnapToTrack();
    Queue::fake([ProcessPhotoAnalysis::class]);
    $fileInfo = [['name' => 'photo.jpg', 'size' => 1024, 'type' => 'image/jpeg']];

    Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->call('_startUpload', 'photo', $fileInfo, false)
        ->set('photo', UploadedFile::fake()->image('meal.jpg'))
        ->set('turnstileToken', 'refreshed-token')
        ->call('_startUpload', 'labelUpload', $fileInfo, false)
        ->assertHasNoErrors()
        ->assertDispatched('upload:generatedSignedUrl')
        ->call('analyze')
        ->assertHasNoErrors();

    Queue::assertPushed(ProcessPhotoAnalysis::class, 1);
});

it('configures Livewire temporary uploads for photo-only hourly throttling', function (): void {
    expect(config('livewire.temporary_file_upload.rules'))
        ->toBe(['required', 'mimes:jpg,jpeg,png,webp', 'max:10240'])
        ->and(config('livewire.temporary_file_upload.preview_mimes'))
        ->toContain('jpg', 'jpeg', 'png', 'webp')
        ->and(config('livewire.temporary_file_upload.middleware'))
        ->toBe('throttle:5,60');
});

it('blocks the analyze call once the per-IP rate limit is exhausted', function (): void {
    fakeTurnstileForSnapToTrack();

    RateLimiter::hit('snap-to-track:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track:127.0.0.1', 3600);
    RateLimiter::hit('snap-to-track:127.0.0.1', 3600);

    FoodPhotoAnalyzerAgent::fake(function (): void {
        throw new Exception('Agent should not have been called when rate limited');
    });

    $file = UploadedFile::fake()->image('food.jpg');

    Livewire::test('pages::snap-to-track')
        ->set('photo', $file)
        ->set('turnstileToken', Turnstile::dummy())
        ->call('analyze')
        ->assertSet('error', 'Too many attempts in a short time. Please try again later; this is separate from your scan allowance.')
        ->assertNoRedirect()
        ->assertSee('on a roll')
        ->assertDontSee('Too many requests. Please try again later.');
});

function exhaustSnapToTrackAnalysisLimit(): void
{
    foreach (range(1, 5) as $i) {
        RateLimiter::hit('snap-to-track:127.0.0.1', 3600);
    }
}

it('shows the guest limit recovery card with signup actions', function (): void {
    exhaustSnapToTrackAnalysisLimit();

    Livewire::test('pages::snap-to-track')
        ->assertSee('on a roll')
        ->assertSee('Keep analyzing — free')
        ->assertSee('Log in');
});

it('sends a limited guest into the app module through registration', function (): void {
    exhaustSnapToTrackAnalysisLimit();

    Livewire::test('pages::snap-to-track')
        ->call('continueInApp', 'register')
        ->assertRedirect(route('register'));

    expect(session('url.intended'))->toBe(route('snap-to-track.index', absolute: false))
        ->and(session('snap_to_track.auth_path'))->toBe('register');
});

it('shows the app shortcut instead of signup actions to a limited member', function (): void {
    $this->actingAs(User::factory()->create());

    exhaustSnapToTrackAnalysisLimit();

    Livewire::test('pages::snap-to-track')
        ->assertSee('Open Snap to Track')
        ->assertSee('pick up right where you left off')
        ->assertDontSee('Keep analyzing — free');
});

it('shows how it works section', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('How it works')
        ->assertSee('Snap a photo of your meal')
        ->assertSee('AI identifies each food item')
        ->assertSee('Get instant macro breakdown');
});

it('shows main app promo section', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('Need more than just tracking?')
        ->assertSee('Get Started');
});

it('shows explore more tools section', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertSee('Explore More Tools')
        ->assertSee('View All Tools');
});

function saveMealAnalysisFixture(): array
{
    return [
        'items' => [
            ['name' => 'Grilled Chicken', 'calories' => 165, 'protein' => 31, 'carbs' => 0, 'fat' => 3.6, 'portion' => '100g'],
        ],
        'total_calories' => 165,
        'total_protein' => 31,
        'total_carbs' => 0,
        'total_fat' => 3.6,
        'confidence' => 85,
    ];
}

it('keeps retired upsells off the tool page', function (): void {
    Livewire::test('pages::snap-to-track')
        ->assertDontSee('Sign up for sharper analysis')
        ->assertDontSee('Altani');
});

function stubSnapPhotoAllowance(int $used): void
{
    app()->instance(ManagesPhotoAnalyses::class, new readonly class($used) implements ManagesPhotoAnalyses
    {
        public function __construct(private int $used) {}

        public function enabled(): bool
        {
            return true;
        }

        public function entitlement(?User $user, ?string $guestId): PhotoEntitlement
        {
            return new PhotoEntitlement(
                enabled: true, limit: 2, used: $this->used, mode: 'trial', canUpgrade: true,
                offer: new PhotoOffer(productId: 7, name: 'Starter', formattedPrice: '$2.99'),
            );
        }

        public function analyze(PhotoAnalysisContext $context, Closure $analyze): FoodAnalysisData
        {
            return $analyze(PhotoModel::standard());
        }
    });
}

it('offers a scan pack after the first successful scan and at the limit', function (): void {
    stubSnapPhotoAllowance(used: 0);

    Livewire::test('pages::snap-to-track')
        ->assertDontSee("Starter\u{00A0}· \$2.99/month")
        ->assertSee('2 free scans · No signup · No card');

    analyzePhotoForSnapToTrack([
        'items' => [['name' => 'Toast', 'calories' => 200, 'protein' => 6, 'carbs' => 30, 'fat' => 5, 'portion' => '1 slice']],
        'total_calories' => 200, 'total_protein' => 6, 'total_carbs' => 30, 'total_fat' => 5, 'confidence' => 85,
    ])->assertRedirect(route('snap-to-track.result'));

    stubSnapPhotoAllowance(used: 1);

    Livewire::test('pages::snap-to-track')
        ->assertSee('1 free scan remaining')
        ->assertDontSee('2 free scans · No signup · No card');

    Livewire::test('pages::snap-to-track-result')
        ->assertSeeInOrder(['Toast', '200 kcal', 'Get 15 scans for $1.99', 'Scan another meal', '1 free scan left', 'Save this meal'])
        ->assertDontSee('Starter');

    stubSnapPhotoAllowance(used: 2);

    Livewire::test('pages::snap-to-track')
        ->assertSee('Scan limit reached')
        ->assertSeeInOrder(['15 more meal scans', 'US$1.99', 'Get 15 scans for $1.99', 'View other pricing options'])
        ->assertSeeHtml('href="'.route('pricing').'"')
        ->assertDontSee('Get Starter')
        ->assertSee('Already have an account? Log in')
        ->assertDontSee('Tap to take photo or upload');
});

it('recovers an accepted scan after losing the response even when the last allowance is reserved', function (): void {
    Queue::fake([ProcessPhotoAnalysis::class]);
    FoodPhotoAnalyzerAgent::fake([saveMealAnalysisFixture()]);
    fakeTurnstileForSnapToTrack();
    stubSnapPhotoAllowance(used: 1);

    $submitted = Livewire::test('pages::snap-to-track')
        ->set('photo', UploadedFile::fake()->image('meal.jpg'))
        ->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze')
        ->assertSet('loading', true)
        ->assertNoRedirect();
    FoodPhotoAnalyzerAgent::assertNeverPrompted();

    $requestId = $submitted->instance()->analysisRequestId;
    stubSnapPhotoAllowance(used: 2);
    session()->forget('snap_to_track.result');

    Livewire::test('pages::snap-to-track')
        ->assertSet('analysisRequestId', $requestId)
        ->assertSet('loading', true)
        ->assertSee('Analyzing your meal')
        ->assertDontSee('Your free scans are complete.')
        ->call('analyze');

    app()->call([new ProcessPhotoAnalysis(PhotoAnalysisRequest::query()->sole()->id), 'handle']);

    Livewire::test('pages::snap-to-track')
        ->assertSet('hasRecoverableResult', true)
        ->assertSee('Your last scan is ready')
        ->assertNoRedirect()
        ->call('refreshAnalysis')
        ->assertRedirect(route('snap-to-track.result'));

    Queue::assertPushed(ProcessPhotoAnalysis::class, 1);
    expect(PhotoAnalysisRequest::query()->count())->toBe(1)
        ->and(AnalysisDraft::query()->count())->toBe(1)
        ->and(session('snap_to_track.result.request_id'))->toBe($requestId);
});

it('does not expose an account scan to another account sharing its guest identity', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $guestId = (string) Str::uuid();
    session()->put('snap_to_track.analysis_guest_id', $guestId);
    PhotoAnalysisRequest::factory()->create([
        'user_id' => $owner->id,
        'guest_id' => $guestId,
        'guest_hash' => hash('sha256', $guestId),
    ]);

    $this->actingAs($other);
    Livewire::test('pages::snap-to-track')
        ->assertSet('analysisRequestId', null)
        ->assertSet('loading', false)
        ->assertSet('hasRecoverableResult', false)
        ->assertDontSee('Analyzing your meal');
});

it('analyzes the selected photo when a different scan is pending in another tab', function (PhotoAnalysisStatus $pendingStatus): void {
    $this->freezeTime();
    Queue::fake([ProcessPhotoAnalysis::class]);
    FoodPhotoAnalyzerAgent::fake()->preventStrayPrompts();
    fakeTurnstileForSnapToTrack();
    $newPhoto = UploadedFile::fake()->image('new-meal.jpg', 20, 20);
    $newImage = base64_encode((string) file_get_contents($newPhoto->getRealPath()));

    $firstTab = Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->set('photo', UploadedFile::fake()->image('first-meal.jpg', 10, 10));
    $secondTab = Livewire::test('pages::snap-to-track')
        ->set('turnstileToken', Turnstile::dummy())
        ->set('photo', $newPhoto);
    $newRequestId = $secondTab->instance()->analysisRequestId;

    $firstTab->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze')->assertSet('loading', true);
    $firstAnalysis = PhotoAnalysisRequest::query()->sole();
    $firstAnalysis->update(['status' => $pendingStatus]);

    $secondTab->set('turnstileToken', verifiedTurnstileTokenForSnapToTrack())
        ->call('analyze')
        ->assertHasNoErrors()
        ->assertSet('analysisRequestId', $newRequestId)
        ->assertSet('loading', true)
        ->assertNoRedirect()
        ->call('analyze')
        ->assertSet('analysisRequestId', $newRequestId);

    $this->assertDatabaseCount('photo_analysis_requests', 2);
    expect(PhotoAnalysisRequest::query()->where('request_id', $newRequestId)->sole()->image_base64)->toBe($newImage);
    expect($firstAnalysis->refresh()->status)->toBe($pendingStatus);
    Queue::assertPushed(ProcessPhotoAnalysis::class, 2);
    FoodPhotoAnalyzerAgent::assertNeverPrompted();
})->with([
    'another scan is queued' => [PhotoAnalysisStatus::Queued],
    'another scan is processing' => [PhotoAnalysisStatus::Processing],
]);

it('does not offer an already saved draft as a recoverable analysis', function (): void {
    analyzePhotoForSnapToTrack(saveMealAnalysisFixture())->assertRedirect();
    AnalysisDraft::query()->sole()->update(['consumed_at' => now()]);

    Livewire::test('pages::snap-to-track')
        ->assertSet('hasRecoverableResult', false)
        ->assertDontSee('Your last scan is ready')
        ->assertSee('Tap to take photo or upload');
});

it('resumes one retry after losing its response without requiring another upload', function (): void {
    Queue::fake([ProcessPhotoAnalysis::class]);
    $guestId = (string) Str::uuid();
    session()->put('snap_to_track.analysis_guest_id', $guestId);
    $failed = PhotoAnalysisRequest::factory()->create([
        'guest_id' => $guestId,
        'guest_hash' => hash('sha256', $guestId),
        'status' => PhotoAnalysisStatus::Failed,
        'failure_code' => PhotoAnalysisFailure::ProviderError,
    ]);

    $first = Livewire::test('pages::snap-to-track')->assertSet('canRetryAnalysis', true);
    $lostResponse = Livewire::test('pages::snap-to-track');
    $first->call('retryAnalysis')->assertSet('loading', true)
        ->assertDispatched('snap-analysis-requested', requestId: $first->instance()->analysisRequestId, retry: true);
    exhaustSnapToTrackAnalysisLimit();

    $lostResponse->call('retryAnalysis')
        ->assertNotDispatched('snap-analysis-requested')
        ->assertSet('loading', true)
        ->assertSet('analysisRequestId', $first->instance()->analysisRequestId)
        ->assertSet('photo', null);

    Queue::assertPushed(ProcessPhotoAnalysis::class, 1);
    expect(PhotoAnalysisRequest::query()->count())->toBe(2)
        ->and($failed->refresh()->retry_request_id)->toBe($first->instance()->analysisRequestId);
});

it('asks for a new photo when too little recovery time remains to retry safely', function (): void {
    $this->freezeTime();
    Queue::fake();
    $guestId = (string) Str::uuid();
    session()->put('snap_to_track.analysis_guest_id', $guestId);
    PhotoAnalysisRequest::factory()->create([
        'guest_id' => $guestId,
        'guest_hash' => hash('sha256', $guestId),
        'status' => PhotoAnalysisStatus::Failed,
        'failure_code' => PhotoAnalysisFailure::Timeout,
        'expires_at' => now()->addSeconds(30),
    ]);

    Livewire::test('pages::snap-to-track')
        ->assertSet('canRetryAnalysis', false)
        ->assertDontSee('Try this photo again')
        ->assertSee('Choose a photo to start a new scan.')
        ->call('retryAnalysis')
        ->assertSet('loading', false);

    $this->assertDatabaseCount('photo_analysis_requests', 1);
    Queue::assertNothingPushed();
});
