<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\StreamEventStore;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\Helpers\FakeStreamEventStore;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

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
        ->assertSee('Add nutrition label')
        ->attach($labelInput, (string) $label->getRealPath())
        ->assertSee('Meal photo')
        ->assertSee('Nutrition label')
        ->click('[aria-label="Remove Nutrition label"]')
        ->assertSee('Add nutrition label')
        ->assertEnabled('[aria-label="Send message"]')
        ->attach($labelInput, (string) $label->getRealPath())
        ->click('[aria-label="Remove Meal photo"]')
        ->assertMissing('[aria-label="Remove Nutrition label"]')
        ->assertDisabled('[aria-label="Send message"]')
        ->attach($mealInput, (string) $meal->getRealPath())
        ->assertSee('Add nutrition label')
        ->attach($labelInput, (string) $label->getRealPath())
        ->click('[aria-label="Send message"]')
        ->assertScript('Array.from(document.querySelectorAll("article figcaption"), caption => caption.textContent)', ['Meal photo', 'Nutrition label'])
        ->assertNoJavaScriptErrors();
});
