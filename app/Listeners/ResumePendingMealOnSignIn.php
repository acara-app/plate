<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\ResolvePendingMeal;
use App\Models\AnalysisDraft;
use App\Models\User;
use Illuminate\Auth\Events\Login;

final readonly class ResumePendingMealOnSignIn
{
    public function __construct(private ResolvePendingMeal $resolvePendingMeal) {}

    public function handle(Login $event): void
    {
        $token = request()->cookie(AnalysisDraft::PENDING_SAVE_COOKIE);

        if (! $event->user instanceof User || ! is_string($token) || ! request()->hasSession() || ! $this->opensDefaultPage()) {
            return;
        }

        $saveUrl = $this->resolvePendingMeal->handle($token, $event->user)?->saveUrl;

        if ($saveUrl !== null) {
            request()->session()->put('url.intended', $saveUrl);
        }
    }

    private function opensDefaultPage(): bool
    {
        $intended = request()->session()->get('url.intended');

        return ! is_string($intended) || in_array(parse_url($intended, PHP_URL_PATH), [
            route('dashboard', absolute: false),
            route('snap-to-track.index', absolute: false),
        ], true);
    }
}
