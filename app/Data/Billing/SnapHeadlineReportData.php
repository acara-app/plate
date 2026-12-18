<?php

declare(strict_types=1);

namespace App\Data\Billing;

use Spatie\LaravelData\Data;

final class SnapHeadlineReportData extends Data
{
    /** @param array<string, array<string, array{count: int, denominator: int, percent: float|null}>> $arms */
    public function __construct(
        public ?string $startsAt,
        public ?string $enrollmentEndsAt,
        public ?string $decisionAt,
        public int $minimumPerArm,
        public string $rule,
        public string $decision,
        public array $arms,
    ) {}
}
