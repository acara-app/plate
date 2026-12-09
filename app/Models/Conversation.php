<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\StreamEventStore;
use Carbon\CarbonInterface;
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Config;

/**
 * @property string $id UUID primary key
 * @property string|null $participant_type Morph alias of the model that owns this conversation
 * @property int|null $participant_id Key of the model that owns this conversation
 * @property string $title Conversation title/summary
 * @property CarbonInterface|null $pinned_at When set, the conversation is pinned to the top of the list and exempt from temporary-chat pruning
 * @property CarbonInterface|null $kept_at When set, the conversation is permanent and exempt from temporary-chat pruning
 * @property CarbonInterface|null $summarization_dispatched_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property-read Model|null $participant
 * @property-read Collection<int, History> $messages
 * @property-read Collection<int, ConversationSummary> $summaries
 */
#[Table(name: 'agent_conversations')]
#[WithoutIncrementing]
#[Unguarded]
final class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory, HasUuids;

    public const string DEFAULT_TITLE = 'New Chat';

    /**
     * @return array{participant_type: string, participant_id: int}
     */
    public static function participantAttributes(User $user): array
    {
        return [
            'participant_type' => $user->getMorphClass(),
            'participant_id' => $user->id,
        ];
    }

    public function casts(): array
    {
        return [
            'id' => 'string',
            'pinned_at' => 'datetime',
            'kept_at' => 'datetime',
            'summarization_dispatched_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function participant(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<History, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(History::class, 'conversation_id')->oldest()->orderBy('id');
    }

    /**
     * @return HasMany<ConversationSummary, $this>
     */
    public function summaries(): HasMany
    {
        return $this->hasMany(ConversationSummary::class, 'conversation_id');
    }

    public function isPinned(): bool
    {
        return $this->pinned_at !== null; // @codeCoverageIgnore
    }

    public function isKept(): bool
    {
        return $this->kept_at !== null; // @codeCoverageIgnore
    }

    public function isPermanent(): bool
    {
        // @codeCoverageIgnoreStart
        if ($this->isPinned()) {
            return true;
        }

        return $this->isKept();
        // @codeCoverageIgnoreEnd
    }

    public function pausedApprovalTurn(): ?History
    {
        return $this->messages()
            ->paused()
            ->reorder('id', 'desc')
            ->get()
            ->first(fn (History $message): bool => $message->hasPendingApprovals());
    }

    public function hasPendingChatStream(): bool
    {
        $liveAfter = now()->subSeconds(StreamEventStore::TTL_SECONDS);

        return $this->messages->contains(
            fn (History $message): bool => $message->isPendingStreamAssistant()
                && $message->created_at->isAfter($liveAfter),
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forUser(Builder $query, User $user): void
    {
        $query->whereMorphedTo('participant', $user);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function expired(Builder $query, ?int $retentionHours = null): void
    {
        // @codeCoverageIgnoreStart
        $retentionHours ??= Config::integer('acara.chat.temporary_retention_hours');

        $query->whereNull('pinned_at')
            ->whereNull('kept_at')
            ->where('updated_at', '<', now()->subHours($retentionHours));
        // @codeCoverageIgnoreEnd
    }
}
