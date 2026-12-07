<?php

declare(strict_types=1);

namespace App\Actions\Messaging;

use App\Enums\ChatPlatform;
use App\Models\UserChatPlatformLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final readonly class LinkChatPlatformByToken
{
    public function handle(ChatPlatform $platform, string $platformUserId, string $token): ?UserChatPlatformLink
    {
        $pending = UserChatPlatformLink::with('user')
            ->where('platform', $platform)
            ->where('linking_token', $token)
            ->whereFuture('token_expires_at')
            ->first();

        $user = $pending?->user;

        if ($pending === null || $user === null) {
            return null;
        }

        return DB::transaction(function () use ($pending, $user, $platform, $platformUserId): UserChatPlatformLink {
            UserChatPlatformLink::query()
                ->where('platform', $platform)->whereKeyNot($pending)
                ->where(function (Builder $query) use ($pending, $platformUserId): void {
                    $query->where('user_id', $pending->user_id)
                        ->orWhere('platform_user_id', $platformUserId);
                })
                ->delete();

            $pending->markAsLinked($user, $platformUserId);
            $pending->refresh();
            $pending->load('user');

            return $pending;
        });
    }
}
