<?php

declare(strict_types=1);

use App\Ai\Agents\AgentRunner;
use App\Ai\Agents\FoodPhotoAnalyzerAgent;
use App\Ai\Agents\NutritionLabelMatcherAgent;
use App\Ai\Agents\NutritionLabelReaderAgent;
use App\Jobs\ProcessChatStream;
use App\Models\Conversation;
use App\Models\User;
use App\Services\StreamEventStore;
use Illuminate\Broadcasting\AnonymousEvent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Ai\Messages\MessageRole;
use Laravel\Ai\Prompts\AgentPrompt;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Sanctum\Sanctum;

it('uses only an explicitly paired nutrition label in the streamed meal analysis', function (bool $pair): void {
    Queue::fake()->except(ProcessChatStream::class);
    Event::fake([AnonymousEvent::class]);
    $this->mock(StreamEventStore::class)->shouldIgnoreMissing();
    $user = User::factory()->create();
    $conversation = Conversation::factory()->forUser($user)->create();
    $food = base64_encode(UploadedFile::fake()->image('wafer.jpg')->get());
    $panel = base64_encode(UploadedFile::fake()->image('panel.png')->get());
    $meal = ['type' => 'file', 'mediaType' => 'image/jpeg', 'url' => 'data:image/jpeg;base64,'.$food];
    $label = ['type' => 'file', 'mediaType' => 'image/png', 'url' => 'data:image/png;base64,'.$panel];
    if ($pair) {
        $meal['providerMetadata']['plate']['role'] = 'meal_photo';
        $label['providerMetadata']['plate']['role'] = 'nutrition_label';
    }

    AgentRunner::fake([new ToolCall('scan', 'analyze_photo', ['query' => 'Analyze my meal']), 'Meal analyzed.'])->preventStrayPrompts();
    FoodPhotoAnalyzerAgent::fake([[
        'items' => [['name' => 'Wafer stick', 'match_name' => 'wafer stick', 'portion' => '1 stick', 'grams' => 7,
            'count' => 1, 'count_unit' => 'stick', 'count_kind' => 'whole', 'calories' => 65, 'carbs' => 8, 'protein' => 1, 'fat' => 2]],
        'total_calories' => 65, 'total_carbs' => 8, 'total_protein' => 1, 'total_fat' => 2, 'confidence' => 80,
    ]])->preventStrayPrompts();
    NutritionLabelReaderAgent::fake([[
        'product_aliases' => ['wafer stick'], 'package' => ['pieces' => 10, 'count_text' => '10 sticks', 'inner_unit_aliases' => ['stick']],
        'columns' => [['flavor' => null, 'flavor_aliases' => [], 'basis_text' => 'per stick', 'basis_kind' => 'piece',
            'basis_pieces' => 1, 'basis_grams' => null, 'package_pieces' => null, 'package_count_text' => null, 'inner_unit_aliases' => ['stick'],
            'nutrients' => ['calories' => 42.8, 'carbs' => 4.0]]],
    ]])->preventStrayPrompts();
    NutritionLabelMatcherAgent::fake()->preventStrayPrompts();

    $photos = $pair ? [$label, $meal] : [$meal, $label];
    $this->actingAs($user)->postJson(route('chat.stream', $conversation->id), [
        'messages' => [['role' => 'user', 'parts' => [['type' => 'text', 'text' => 'Analyze my meal.'], ...$photos]]],
    ])->assertAccepted();

    AgentRunner::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->attachments->count() === ($pair ? 1 : 2)
        && $prompt->attachments->first()->base64 === $food);
    if ($pair) {
        NutritionLabelReaderAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->attachments->sole()->base64 === $panel);
    } else {
        NutritionLabelReaderAgent::assertNeverPrompted();
    }

    $assistant = $conversation->messages()->where('role', MessageRole::Assistant)->sole();
    $result = json_decode($assistant->toolCalls()[0]['result'], true, flags: JSON_THROW_ON_ERROR);
    expect($result['items'][0]['portion'])->toBe('1 stick')
        ->and($result['items'][0]['grams'])->toBe(7)
        ->and($result['total_carbs'])->toBe($pair ? 4 : 8)
        ->and($result['total_calories'])->toBe($pair ? 42.8 : 65)
        ->and($result['items'][0]['label_nutrients'] ?? [])->toBe($pair ? ['calories', 'carbs'] : []);

    Sanctum::actingAs($user, ['chat:converse']);
    $this->getJson(route('api.v2.chat.show', $conversation->id))->assertOk()
        ->assertJsonPath('messages.0.parts.1', $photos[0])
        ->assertJsonPath('messages.0.parts.2', $photos[1]);
})->with(['label first in a marked pair' => [true], 'two ordinary photos' => [false]]);

it('rejects an invalid marked pair before starting a chat turn', function (array $roles, bool $validImage): void {
    Queue::fake();
    $user = User::factory()->create();
    $conversation = Conversation::factory()->forUser($user)->create();
    $image = UploadedFile::fake()->image('photo.png')->get();
    $parts = [];

    foreach ($roles as $role) {
        $bytes = $role === 'nutrition_label' && ! $validImage ? 'unreadable' : $image;
        $part = ['type' => 'file', 'mediaType' => 'image/png', 'url' => 'data:image/png;base64,'.base64_encode($bytes)];
        if ($role !== null) {
            $part['providerMetadata']['plate']['role'] = $role;
        }

        $parts[] = $part;
    }

    $this->actingAs($user)->postJson(route('chat.stream', $conversation->id), [
        'messages' => [['role' => 'user', 'parts' => $parts]],
    ])->assertUnprocessable()->assertJsonValidationErrors('messages');

    expect($conversation->messages()->count())->toBe(0);
    Queue::assertNotPushed(ProcessChatStream::class);
})->with([
    'only a label' => [['nutrition_label'], true],
    'two labels' => [['nutrition_label', 'nutrition_label'], true],
    'extra unmarked photo' => [['meal_photo', 'nutrition_label', null], true],
    'unreadable label' => [['meal_photo', 'nutrition_label'], false],
]);
