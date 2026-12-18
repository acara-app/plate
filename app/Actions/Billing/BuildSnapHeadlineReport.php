<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Data\Billing\SnapHeadlineArm;
use App\Data\Billing\SnapHeadlineReportData;
use App\Enums\SnapFunnelStage;
use App\Models\SnapJourney;
use App\Services\Billing\SnapHeadlineExperiment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class BuildSnapHeadlineReport
{
    public function handle(): SnapHeadlineReportData
    {
        $start = SnapHeadlineExperiment::startsAt();
        $end = $start?->addDays(SnapHeadlineExperiment::ENROLLMENT_DAYS);
        $final = $end?->addDays(SnapHeadlineExperiment::FOLLOW_UP_DAYS);
        $arms = [
            SnapHeadlineExperiment::CONTROL => new SnapHeadlineArm,
            SnapHeadlineExperiment::PERSONALIZED => new SnapHeadlineArm,
        ];

        if ($start instanceof CarbonImmutable && $end !== null && ! $start->isFuture()) {
            $journeys = SnapJourney::query()->where('internal', false)
                ->whereHas('events', fn (Builder $query) => $query->where('name', SnapFunnelStage::HeadlineExposed->value)
                    ->where('created_at', '>=', $start)->where('created_at', '<', $end))
                ->with('events')->lazyById(200);

            foreach ($journeys as $journey) {
                $this->countJourney($journey, $arms, $start, $end);
            }
        }

        return new SnapHeadlineReportData(
            startsAt: $start?->toIso8601String(),
            enrollmentEndsAt: $end?->toIso8601String(),
            decisionAt: $final?->toIso8601String(),
            minimumPerArm: SnapHeadlineExperiment::MINIMUM_PER_ARM,
            effectiveSamples: array_map(fn (SnapHeadlineArm $arm): float => round($arm->effectiveSample(), 2), $arms),
            rule: 'Fixed '.SnapHeadlineExperiment::ENROLLMENT_DAYS.' days plus '.SnapHeadlineExperiment::FOLLOW_UP_DAYS.' days follow-up. Two-sided pooled proportion test at 5% with repeat journeys weighted as fully correlated per guest, designed for 0.5% to 1.5% at 80% power. No early winner. Verify delivery of checkout.session.completed on the active Stripe webhook before interpreting completions.',
            decision: match (true) {
                ! $start instanceof CarbonImmutable => 'disabled',
                $start->isFuture() => 'scheduled',
                $final?->isFuture() => 'pending',
                default => SnapHeadlineExperiment::decision($arms[SnapHeadlineExperiment::CONTROL], $arms[SnapHeadlineExperiment::PERSONALIZED]),
            },
            arms: array_map(fn (SnapHeadlineArm $arm): array => $arm->metrics(), $arms),
        );
    }

    /** @param array<string, SnapHeadlineArm> $arms */
    private function countJourney(SnapJourney $journey, array $arms, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $expires = $journey->started_at->addDays(SnapHeadlineExperiment::FOLLOW_UP_DAYS);
        $arm = null;
        $clicked = false;
        $completed = false;
        $saved = false;
        $paid = false;
        $purchases = [];

        foreach ($journey->events->sortBy([['created_at', 'asc'], ['id', 'asc']]) as $event) {
            $properties = $event->properties;
            $stage = SnapFunnelStage::tryFrom($event->name);
            if (in_array($stage, [SnapFunnelStage::FirstPayment, SnapFunnelStage::CheckoutCompleted], true) && ($properties['live'] ?? false) !== true) {
                return;
            }

            if ($event->created_at->lt($start) || $event->created_at->gte($expires) || $event->created_at->isFuture()) {
                continue;
            }

            $result = ($properties['placement'] ?? null) === 'result';
            $variant = $properties['headline_arm'] ?? null;
            if ($stage === SnapFunnelStage::HeadlineExposed && $result && $event->created_at->lt($end) && is_string($variant) && isset($arms[$variant])) {
                if ($arm !== null && $arm !== $variant) {
                    return;
                }

                $arm = $variant;
            }

            if ($arm === null) {
                continue;
            }

            $saved = $saved || $stage === SnapFunnelStage::MealSaved;
            $paid = $paid || $stage === SnapFunnelStage::FirstPayment;

            if (! $result) {
                continue;
            }

            $purchase = $properties['purchase_id'] ?? null;
            if ($stage === SnapFunnelStage::CheckoutCompleted && is_string($purchase) && isset($purchases[$purchase])) {
                $completed = true;
            }

            if ($variant !== $arm) {
                continue;
            }

            if ($stage === SnapFunnelStage::UpgradeClicked) {
                $clicked = true;
            }

            if ($stage === SnapFunnelStage::CheckoutStarted && is_string($purchase)) {
                $purchases[$purchase] = true;
            }
        }

        if ($arm === null) {
            return;
        }

        $counts = $arms[$arm];
        $counts->expose($journey->guest_hash ?? $journey->id);
        $counts->clicks += (int) $clicked;
        $counts->checkouts += (int) ($purchases !== []);
        $counts->completions += (int) $completed;
        $counts->saves += (int) $saved;
        if (! $expires->isFuture()) {
            $counts->completedJourneys++;
            $counts->payments += (int) $paid;
        }
    }
}
