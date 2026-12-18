<?php

declare(strict_types=1);

namespace App\Data\Billing;

final class SnapHeadlineArm
{
    public int $viewers = 0;

    public int $completedJourneys = 0;

    public int $clicks = 0;

    public int $checkouts = 0;

    public int $completions = 0;

    public int $saves = 0;

    public int $payments = 0;

    /** @var array<string, int> */
    private array $journeysPerVisitor = [];

    public function expose(string $visitor): void
    {
        $this->viewers++;
        $this->journeysPerVisitor[$visitor] = ($this->journeysPerVisitor[$visitor] ?? 0) + 1;
    }

    public function effectiveSample(): float
    {
        $sumOfSquares = array_sum(array_map(static fn (int $count): int => $count ** 2, $this->journeysPerVisitor));

        return $sumOfSquares === 0 ? $this->viewers : $this->viewers ** 2 / $sumOfSquares;
    }

    /** @return array<string, array{count: int, denominator: int, percent: float|null}> */
    public function metrics(): array
    {
        return [
            'checkout_starts' => $this->rate($this->checkouts, $this->viewers),
            'upgrade_clicks' => $this->rate($this->clicks, $this->viewers),
            'checkout_completions' => $this->rate($this->completions, $this->viewers),
            'meal_saves' => $this->rate($this->saves, $this->viewers),
            'first_payments' => $this->rate($this->payments, $this->completedJourneys),
        ];
    }

    /** @return array{count: int, denominator: int, percent: float|null} */
    private function rate(int $count, int $denominator): array
    {
        return [
            'count' => $count,
            'denominator' => $denominator,
            'percent' => $denominator > 0 ? round(100 * $count / $denominator, 3) : null,
        ];
    }
}
