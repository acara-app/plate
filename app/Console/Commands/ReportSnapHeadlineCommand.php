<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Billing\BuildSnapHeadlineReport;
use App\Services\Billing\SnapHeadlineExperiment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('snap:headline-report {--json : Print the experiment report as JSON}')]
#[Description('Compare the control and calorie headlines on the public result card')]
final class ReportSnapHeadlineCommand extends Command
{
    public function handle(BuildSnapHeadlineReport $build): int
    {
        $report = $build->handle();
        if ($this->option('json')) {
            $this->line($report->toJson(JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }

        $this->line($report->rule);
        $this->line("Minimum {$report->minimumPerArm} effective observations per arm. Decision: {$report->decision}");
        if ($report->startsAt === null) {
            $this->line('Set SNAP_HEADLINE_START to a UTC date (YYYY-MM-DD) to schedule enrollment.');

            return self::SUCCESS;
        }

        $this->line("Enrollment {$report->startsAt} to {$report->enrollmentEndsAt}. Final analysis {$report->decisionAt}.");
        $rows = [];
        foreach ($report->arms as $arm => $metrics) {
            $this->line("Arm {$arm} effective sample: {$report->effectiveSamples[$arm]}");
            foreach ($metrics as $name => $metric) {
                $rows[] = [$arm, $name, $metric['count'], $metric['denominator'], $metric['percent'] === null ? '—' : $metric['percent'].'%'];
            }
        }

        $this->table(['Arm', 'Outcome', 'Journeys', 'Exposed', 'Rate'], $rows);
        $this->line('A is the concurrent control. First payments include only journeys with '.SnapHeadlineExperiment::FOLLOW_UP_DAYS.' full days of follow-up.');

        return self::SUCCESS;
    }
}
