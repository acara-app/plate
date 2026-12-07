<?php

declare(strict_types=1);

use App\Utilities\LanguageUtil;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

covers(LanguageUtil::class);

it('returns all languages', function (): void {
    expect(LanguageUtil::all())
        ->toBe(['en' => 'English', 'mn' => 'Монгол', 'fr' => 'Français']);
});

it('returns language keys', function (): void {
    expect(LanguageUtil::keys())->toBe(['en', 'mn', 'fr']);
});

it('returns default language', function (): void {
    expect(LanguageUtil::default())->toBe('en');
});

dataset('valid languages', [
    'English' => ['en', 'English'],
    'Монгол' => ['mn', 'Монгол'],
    'Français' => ['fr', 'Français'],
]);

it('gets language by code', function (string $code, string $label): void {
    expect(LanguageUtil::get($code))->toBe($label);
})->with('valid languages');

it('returns null for unknown code', function (): void {
    expect(LanguageUtil::get('xx'))->toBeNull();
});

it('checks language exists', function (string $code): void {
    expect(LanguageUtil::has($code))->toBeTrue();
})->with('valid languages');

it('returns false for unknown code', function (): void {
    expect(LanguageUtil::has('xx'))->toBeFalse();
});

it('resolves a supported code to its label and code', function (string $code, string $label): void {
    expect(LanguageUtil::resolve($code))
        ->toBe(['label' => $label, 'code' => $code]);
})->with('valid languages');

it('resolves null to the default language', function (): void {
    expect(LanguageUtil::resolve(null))
        ->toBe(['label' => 'English', 'code' => 'en']);
});

it('collapses an unsupported code to the default language', function (): void {
    expect(LanguageUtil::resolve('xx'))
        ->toBe(['label' => 'English', 'code' => 'en']);
});

it('returns empty array when locale directory does not exist', function (): void {
    File::shouldReceive('isDirectory')->with(lang_path('xx'))->andReturn(false);

    expect(LanguageUtil::translations('xx'))->toBe([], 'An unknown language should return an empty translation map.');
});

it('returns translations for existing locale', function (): void {
    $filePath = lang_path('en/auth.php');

    File::shouldReceive('isDirectory')->with(lang_path('en'))->andReturn(true);
    File::shouldReceive('files')->with(lang_path('en'))->andReturn([
        new SplFileInfo($filePath, lang_path('en'), 'auth.php'),
    ]);

    $result = LanguageUtil::translations('en');

    expect($result)->toHaveKey('auth');
});
