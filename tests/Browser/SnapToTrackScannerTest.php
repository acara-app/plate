<?php

declare(strict_types=1);

use App\Enums\ConsentPurpose;
use App\Models\Consent;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class);

it('gives every photo chosen in the scanner its own analysis request ID', function (): void {
    $user = User::factory()->create(['privacy_version' => config()->string('acara.privacy_policy_version')]);
    Consent::factory()->for($user)->create(['purpose' => ConsentPurpose::ProcessHealthData]);
    UserProfile::factory()->for($user)->create(['onboarding_completed' => true]);
    $this->actingAs($user);
    $photo = UploadedFile::fake()->image('meal.jpg', 64, 64);

    $page = visit(route('snap-to-track.index', absolute: false))
        ->assertMissing('#snap-nutrition-label')
        ->attach('#snap-photo', (string) $photo->getRealPath());
    $firstRequestId = $page->value('input[name="analysis_request_id"]');

    $label = UploadedFile::fake()->image('nutrition-label.jpg', 48, 64);
    $page->attach('#snap-nutrition-label', (string) $label->getRealPath())
        ->assertValueIsNot('input[name="analysis_request_id"]', $firstRequestId)
        ->assertPresent('button[aria-label="Remove nutrition label photo"]');
    $pairedRequestId = $page->value('input[name="analysis_request_id"]');

    $page->attach('#snap-photo', (string) $photo->getRealPath())
        ->assertMissing('button[aria-label="Remove nutrition label photo"]')
        ->assertValueIsNot('input[name="analysis_request_id"]', $pairedRequestId)
        ->assertNoJavaScriptErrors();
});
