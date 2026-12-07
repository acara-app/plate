<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\History;
use App\Models\User;
use App\Services\StreamEventStore;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Messages\MessageRole;
use Tests\Helpers\FakeCamera;
use Tests\Helpers\FakeStreamEventStore;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

it('lets a user manage a meal and label pair and keeps their roles when the dashboard opens chat', function (): void {
    Queue::fake();
    $this->app->instance(StreamEventStore::class, new FakeStreamEventStore);
    $user = User::factory()->create();
    $this->actingAs($user);

    $meal = UploadedFile::fake()->image('meal.jpg');
    $label = UploadedFile::fake()->image('label.png');
    $mealInput = 'input[type=file][multiple]';
    $labelInput = 'input[type=file]:not([multiple])';

    visit(route('dashboard', absolute: false))
        ->attach($mealInput, (string) $meal->getRealPath())
        ->assertSee('Take label photo')
        ->attach($labelInput, (string) $label->getRealPath())
        ->assertSee('Meal photo')
        ->assertSee('Nutrition label')
        ->click('[aria-label="Remove Nutrition label"]')
        ->assertSee('Take label photo')
        ->assertEnabled('[aria-label="Send message"]')
        ->attach($labelInput, (string) $label->getRealPath())
        ->click('[aria-label="Remove Meal photo"]')
        ->assertMissing('[aria-label="Remove Nutrition label"]')
        ->assertDisabled('[aria-label="Send message"]')
        ->attach($mealInput, (string) $meal->getRealPath())
        ->assertSee('Take label photo')
        ->attach($labelInput, (string) $label->getRealPath())
        ->click('[aria-label="Send message"]')
        ->assertScript('Array.from(document.querySelectorAll("article figcaption"), caption => caption.textContent)', ['Meal photo', 'Nutrition label'])
        ->assertNoJavaScriptErrors();
});

it('keeps the draft while a label is retaken and sends the meal with only the new label', function (): void {
    Queue::fake();
    $this->app->instance(StreamEventStore::class, new FakeStreamEventStore);
    $user = User::factory()->create();
    $conversation = Conversation::factory()->forUser($user)->create();
    $this->actingAs($user);

    $draft = "How many carbs are in this?\nI ate half of it.";
    $meal = UploadedFile::fake()->image('meal.jpg');
    $label = UploadedFile::fake()->image('label.png');

    $page = visit(route('chat.create', $conversation->id, absolute: false))
        ->fill('textarea[aria-label="Message Acara"]', $draft)
        ->attach('input[type=file][multiple]', (string) $meal->getRealPath());
    $page->script(FakeCamera::install());
    $page->script('window.cameraDenied = true');

    $page->click('button[aria-label="Take label photo"]')
        ->assertSee('Camera access is blocked')
        ->attach('input[type=file]:not([multiple])', (string) $label->getRealPath())
        ->assertMissing('[role="dialog"]')
        ->assertSee('Nutrition label');
    $page->script('window.cameraDenied = false');

    $page->click('button[aria-label="Retake label photo"]')
        ->click('button[aria-label="Capture photo"]')
        ->assertMissing('[role="dialog"]')
        ->assertValue('textarea[aria-label="Message Acara"]', $draft)
        ->click('[aria-label="Send message"]')
        ->assertNoJavaScriptErrors();
    $page->script(<<<'JS'
        new Promise((resolve, reject) => {
            const giveUp = setTimeout(() => reject(new Error('The message was not sent.')), 5000);
            const poll = setInterval(() => {
                if (performance.getEntriesByType('resource').some((entry) => entry.name.includes('/chat/stream/'))) {
                    clearInterval(poll);
                    clearTimeout(giveUp);
                    resolve(true);
                }
            }, 50);
        })
        JS);

    $message = History::query()->where('role', MessageRole::User)->sole();

    expect($message->content)->toBe($draft)
        ->and(array_column($message->attachments, 'role'))->toBe(['meal_photo', 'nutrition_label'])
        ->and(array_column($message->attachments, 'mime'))->toBe(['image/jpeg', 'image/jpeg']);
});

it('keeps the original photos and draft after cancelling a label replacement that finishes late', function (): void {
    $user = User::factory()->create();
    $conversation = Conversation::factory()->forUser($user)->create();
    $this->actingAs($user);

    $meal = UploadedFile::fake()->image('meal.jpg');
    $label = UploadedFile::fake()->image('label.png');
    $replacement = UploadedFile::fake()->image('replacement.jpg');
    $draft = 'I had half of this meal.';
    $labelInput = 'input[type=file]:not([multiple])';
    $photos = 'Array.from(document.querySelectorAll("[aria-label=\"Message Acara\"] ul img"), image => image.src)';

    $page = visit(route('chat.create', $conversation->id, absolute: false))
        ->fill('textarea[aria-label="Message Acara"]', $draft)
        ->attach('input[type=file][multiple]', (string) $meal->getRealPath())
        ->attach($labelInput, (string) $label->getRealPath())
        ->assertPresent('button[aria-label="Retake label photo"]');

    $originals = $page->script($photos);
    expect($originals)->toHaveCount(2);

    $page->script(<<<'JS'
        (() => {
            const read = FileReader.prototype.readAsDataURL;
            FileReader.prototype.readAsDataURL = function (file) {
                FileReader.prototype.readAsDataURL = read;
                const complete = this.onload;
                this.onload = (event) => {
                    window.finishReplacement = () => complete.call(this, event);
                };
                read.call(this, file);
            };
        })()
        JS);

    $page->attach($labelInput, (string) $replacement->getRealPath())
        ->assertSee('Preparing label…')
        ->assertDisabled('[aria-label="Send message"]')
        ->assertScript('typeof window.finishReplacement', 'function')
        ->click('Cancel')
        ->assertEnabled('[aria-label="Send message"]');

    $page->script('window.finishReplacement()');
    $page->assertScript($photos, $originals)
        ->assertValue('textarea[aria-label="Message Acara"]', $draft)
        ->assertNoJavaScriptErrors();
});
