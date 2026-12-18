<?php

declare(strict_types=1);

use App\Data\Billing\SnapHeadlineArm;
use App\Services\Billing\SnapHeadlineExperiment;

it('enrolls only during the fixed UTC window', function (?string $date, bool $active): void {
    $this->travelTo(now('UTC')->setDate(2027, 3, 26)->startOfDay());
    config(['acara.snap.headline_start' => $date]);

    $arm = SnapHeadlineExperiment::assign('visitor', 490);

    expect($arm !== null)->toBe($active);
})->with([
    'disabled' => [null, false],
    'invalid date' => ['2027-02-30', false],
    'future launch' => ['2027-03-27', false],
    'launch day' => ['2027-03-26', true],
    'last enrollment day' => ['2027-01-02', true],
    '84 days elapsed' => ['2027-01-01', false],
]);

it('requires enough journeys, checkout starts and evidence to declare a winner', function (int $controlViewers, int $controlCheckouts, int $personalizedCheckouts, string $expected): void {
    $control = new SnapHeadlineArm;
    $control->viewers = $controlViewers;
    $control->checkouts = $controlCheckouts;

    $personalized = new SnapHeadlineArm;
    $personalized->viewers = 2000;
    $personalized->checkouts = $personalizedCheckouts;

    expect(SnapHeadlineExperiment::decision($control, $personalized))->toBe($expected);
})->with([
    'undersized control' => [1999, 10, 30, 'inconclusive'],
    'sparse checkouts' => [2000, 0, 9, 'inconclusive'],
    'similar rates' => [2000, 20, 21, 'inconclusive'],
    'control wins' => [2000, 30, 10, 'A'],
    'personalized wins' => [2000, 10, 30, 'B'],
]);
