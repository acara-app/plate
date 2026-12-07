<?php

declare(strict_types=1);

use App\Ai\Agents\AgentRunner;
use App\Models\Conversation;
use App\Models\ConversationSummary;
use App\Models\History;
use App\Models\User;
use Laravel\Ai\Enums\MessageStatus;
use Laravel\Ai\Messages\MessageRole;

covers(History::class);

it('has correct fillable attributes', function (): void {
    $history = new History();

    expect($history->getGuarded())->toBe([], 'The model should have an empty list of guarded attributes.');
});

it('has correct casts', function (): void {
    $history = new History();
    $casts = $history->casts();

    expect($casts)
        ->toHaveKey('created_at', 'datetime')
        ->toHaveKey('updated_at', 'datetime')
        ->toHaveKey('role', MessageRole::class)
        ->toHaveKey('attachments', 'array')
        ->toHaveKey('steps', 'array')
        ->toHaveKey('status', MessageStatus::class)
        ->toHaveKey('usage', 'array')
        ->toHaveKey('meta', 'array');
});

it('uses agent_conversation_messages table', function (): void {
    $history = new History();

    expect($history->getTable())->toBe('agent_conversation_messages');
});

it('belongs to a conversation', function (): void {
    $conversation = Conversation::factory()->create();
    $history = History::factory()->forConversation($conversation)->create();

    expect($history->conversation)->toBeInstanceOf(Conversation::class)
        ->and($history->conversation->id)->toBe($conversation->id);
});

it('belongs to a participant', function (): void {
    $history = History::factory()->create();

    expect($history->participant)->toBeInstanceOf(User::class);
});

it('casts role to MessageRole enum', function (): void {
    $userMessage = History::factory()->userMessage()->create();
    $assistantMessage = History::factory()->assistantMessage()->create();

    expect($userMessage->role)->toBe(MessageRole::User)
        ->and($assistantMessage->role)->toBe(MessageRole::Assistant);
});

it('casts array fields to arrays', function (): void {
    $history = History::factory()->create([
        'attachments' => ['file1.pdf', 'file2.jpg'],
        'steps' => [['content' => 'Hi', 'tool_calls' => [], 'reasoning' => '', 'replay_blocks' => [], 'provider_tool_calls' => []]],
        'usage' => ['tokens' => 100],
        'meta' => ['key' => 'value'],
    ]);

    expect($history->attachments)->toBeArray()->toHaveCount(2)
        ->and($history->steps)->toBeArray()->toHaveCount(1)
        ->and($history->usage)->toBeArray()->toHaveKey('tokens')
        ->and($history->meta)->toBeArray()->toHaveKey('key');
});

it('defaults agent to AgentRunner', function (): void {
    $history = History::factory()->create();

    expect($history->agent)->toBe(AgentRunner::class);
});

it('can set custom agent', function (): void {
    $customAgent = 'App\Ai\Agents\CustomAgent';
    $history = History::factory()->withAgent($customAgent)->create();

    expect($history->agent)->toBe($customAgent);
});

it('factory creates user message correctly', function (): void {
    $history = History::factory()->userMessage()->create();

    expect($history->role)->toBe(MessageRole::User)
        ->and($history->steps)->toBeEmpty()
        ->and($history->usage)->toBeEmpty();
});

it('factory creates assistant message correctly', function (): void {
    $history = History::factory()->assistantMessage()->create();

    expect($history->role)->toBe(MessageRole::Assistant)
        ->and($history->attachments)->toBeEmpty();
});

it('can create history for specific conversation', function (): void {
    $conversation = Conversation::factory()->create();
    $history = History::factory()->forConversation($conversation)->create();

    expect($history->conversation_id)->toBe($conversation->id)
        ->and($history->participant_id)->toBe($conversation->participant_id);
});

it('can create history for specific participant', function (): void {
    $user = User::factory()->create();
    $history = History::factory()->forUser($user)->create();

    expect($history->participant_type)->toBe('user')
        ->and($history->participant_id)->toBe($user->id);
});

it('generates UUID id on creation', function (): void {
    $history = History::factory()->create();

    expect($history->id)->toBeString()
        ->and($history->id)->not->toBeEmpty();
});

it('factory creates valid history', function (): void {
    $history = History::factory()->create();

    expect($history->exists)->toBeTrue()
        ->and($history->content)->toBeString()
        ->and($history->agent)->toBeString()
        ->and($history->conversation_id)->toBeString()
        ->and($history->participant_id)->toBeInt();
});

it('stores content correctly', function (): void {
    $content = 'This is a test message content';
    $history = History::factory()->create(['content' => $content]);

    expect($history->content)->toBe($content);
});

it('can have multiple messages in same conversation', function (): void {
    $conversation = Conversation::factory()->create();

    History::factory()->forConversation($conversation)->userMessage()->create();
    History::factory()->forConversation($conversation)->assistantMessage()->create();
    History::factory()->forConversation($conversation)->userMessage()->create();

    expect($conversation->messages)->toHaveCount(3);
});

it('maintains separate histories for different conversations', function (): void {
    $conversation1 = Conversation::factory()->create();
    $conversation2 = Conversation::factory()->create();

    History::factory()->forConversation($conversation1)->create();
    History::factory()->forConversation($conversation1)->create();
    History::factory()->forConversation($conversation2)->create();

    expect($conversation1->messages)->toHaveCount(2)
        ->and($conversation2->messages)->toHaveCount(1);
});

it('belongs to a summary', function (): void {
    $conversation = Conversation::factory()->create();
    $summary = ConversationSummary::factory()->create(['conversation_id' => $conversation->id]);
    $history = History::factory()->forConversation($conversation)->create([
        'summary_id' => $summary->id,
    ]);

    expect($history->summary)->toBeInstanceOf(ConversationSummary::class)
        ->and($history->summary->id)->toBe($summary->id);
});
