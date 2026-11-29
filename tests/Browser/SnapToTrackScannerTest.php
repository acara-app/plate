<?php

declare(strict_types=1);

use App\Enums\ConsentPurpose;
use App\Models\Consent;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Helpers\FakeCamera;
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

it('retakes only the nutrition label and analyzes it with the original meal photo', function (): void {
    $user = User::factory()->create(['privacy_version' => config()->string('acara.privacy_policy_version')]);
    Consent::factory()->for($user)->create(['purpose' => ConsentPurpose::ProcessHealthData]);
    UserProfile::factory()->for($user)->create(['onboarding_completed' => true]);
    $this->actingAs($user);
    $meal = UploadedFile::fake()->image('meal.jpg', 64, 64);

    $page = visit(route('snap-to-track.index', absolute: false))
        ->attach('#snap-photo', (string) $meal->getRealPath());
    $page->script(FakeCamera::install());

    $page->click('button[aria-label="Take label photo"]')
        ->click('button[aria-label="Capture photo"]')
        ->assertMissing('[role="dialog"]')
        ->assertPresent('[data-test="snap-label-preview"]');
    $requestId = $page->value('input[name="analysis_request_id"]');

    $page->click('button[aria-label="Retake label photo"]')
        ->click('button[aria-label="Close camera"]')
        ->assertMissing('[role="dialog"]')
        ->assertValue('input[name="analysis_request_id"]', $requestId);
    $page->script('window.cameraFrame = [480, 640]');

    $page->click('button[aria-label="Retake label photo"]')
        ->click('button[aria-label="Capture photo"]')
        ->assertMissing('[role="dialog"]')
        ->assertValueIsNot('input[name="analysis_request_id"]', $requestId);
    $page->script(<<<'JS'
        (() => {
            const send = XMLHttpRequest.prototype.send;
            XMLHttpRequest.prototype.send = function (body) {
                if (body instanceof FormData && body.has('photo')) {
                    window.analyzed = body;
                    return;
                }
                send.call(this, body);
            };
            return true;
        })()
        JS);
    $page->click('button[type="submit"]');

    expect($page->script(<<<'JS'
        new Promise((resolve, reject) => {
            const giveUp = setTimeout(() => reject(new Error('The scan was not submitted.')), 5000);
            const poll = setInterval(async () => {
                if (!window.analyzed) {
                    return;
                }
                clearInterval(poll);
                clearTimeout(giveUp);
                const labels = window.analyzed.getAll('label_photo');
                const label = await createImageBitmap(labels[0]);
                resolve([window.analyzed.get('photo').size, labels.length, label.width, label.height]);
            }, 50);
        })
        JS))->toBe([$meal->getSize(), 1, 480, 640]);
});
