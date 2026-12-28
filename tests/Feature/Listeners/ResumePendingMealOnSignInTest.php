<?php

declare(strict_types=1);

use App\Actions\CreateAnalysisDraftAction;
use App\Data\FoodAnalysisData;
use App\Enums\AnalysisDraftSource;
use App\Listeners\ResumePendingMealOnSignIn;
use App\Models\AnalysisDraft;
use App\Models\HealthSyncSample;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

covers(ResumePendingMealOnSignIn::class);

beforeEach(function (): void {
    $this->user = User::factory()->withoutTwoFactor()->create(['email' => 'test@example.com', 'password' => Hash::make('password')]);
    $this->token = resolve(CreateAnalysisDraftAction::class)->handle(
        FoodAnalysisData::from(AnalysisDraft::factory()->make()->payload),
        AnalysisDraftSource::PublicSnapToTrack,
    );
    $this->signIn = fn (?string $intended) => $this->withCookie(AnalysisDraft::PENDING_SAVE_COOKIE, $this->token)
        ->withSession($intended === null ? [] : ['url.intended' => $intended])
        ->post(route('login.store'), ['email' => 'test@example.com', 'password' => 'password']);
});

it('saves the meal at its original time when the visitor signs in hours later', function (?string $intended): void {
    $analyzedAt = AnalysisDraft::query()->sole()->created_at;
    $this->travel(10)->hours();
    $saveUrl = route('snap-to-track.save', ['draft' => $this->token], absolute: false);

    ($this->signIn)($intended)->assertRedirect($saveUrl);
    $this->get($saveUrl);

    expect(HealthSyncSample::query()->whereBelongsTo($this->user)->firstOrFail()->measured_at->equalTo($analyzedAt))->toBeTrue();
})->with([
    'straight from the login page' => [null],
    'after opening the scanner' => ['/app/snap-to-track'],
    'after opening the dashboard' => ['http://localhost/dashboard'],
]);

it('leaves the sign-in destination alone', function (array $draft, ?string $intended, string $destination): void {
    AnalysisDraft::query()->sole()->update($draft);

    ($this->signIn)($intended)->assertRedirect($destination);
})->with([
    'on the way to checkout' => [[], '/checkout/subscription', '/checkout/subscription'],
    'meal already saved' => [['consumed_at' => '2026-01-01 00:00:00'], null, '/dashboard'],
    'meal expired' => [['expires_at' => '2026-01-01 00:00:00'], null, '/dashboard'],
]);
