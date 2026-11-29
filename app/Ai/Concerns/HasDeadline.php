<?php

declare(strict_types=1);

namespace App\Ai\Concerns;

use Carbon\CarbonInterface;

trait HasDeadline
{
    private const int MIN_SECONDS_LEFT = 10;

    private ?CarbonInterface $deadline = null;

    public function withDeadline(?CarbonInterface $deadline): static
    {
        $agent = clone $this;
        $agent->deadline = $deadline;

        return $agent;
    }

    public function hasTimeLeft(): bool
    {
        return ! $this->deadline instanceof CarbonInterface || now()->diffInSeconds($this->deadline) >= self::MIN_SECONDS_LEFT;
    }

    private function timeoutBeforeDeadline(int $limit): int
    {
        if (! $this->deadline instanceof CarbonInterface) {
            return $limit;
        }

        return max(1, min($limit, (int) now()->diffInSeconds($this->deadline)));
    }
}
