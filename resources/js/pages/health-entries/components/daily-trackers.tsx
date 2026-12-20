import useWeightUnit from '@/hooks/use-weight-unit';
import { displayWeight } from '@/lib/body-measurements';
import WeightSheet from './weight-sheet';
import { Progress } from '@/components/ui/progress';
import { cn } from '@/lib/utils';
import type { DailyWeight, DailyWellness } from '@/types/diabetes';
import { usePage } from '@inertiajs/react';
import { GlassWater, Scale, Plus, Pencil } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { formatAmount } from './macros';
import WaterSheet from './water-sheet';
import { WATER_TONE } from './wellness';

const CARD =
    'flex min-w-0 flex-col gap-4 rounded-3xl bg-card p-4 text-left shadow-xs ring-1 ring-border/60';

export default function DailyTrackers({
    date,
    isToday,
    weight,
    wellness,
}: {
    date: string;
    isToday: boolean;
    weight: DailyWeight;
    wellness: DailyWellness;
}) {
    const { t, i18n } = useTranslation('common');
    const { url } = usePage();
    const locale = i18n.resolvedLanguage;
    const [sheet, setSheet] = useState(() => ({
        key: 0,
        open: new URLSearchParams(url.split('?')[1]).get('log') === 'water',
    }));
    const [weightOpen, setWeightOpen] = useState(false);
    const unit = useWeightUnit();
    const weightLabel = t('health_entries.vitals.weight_label');
    const weightValue =
        weight.kg === null ? null : displayWeight(weight.kg, unit);
    const editing = weight.logged && !weight.synced;
    const status = weight.synced
        ? t('health_entries.trackers.weight_synced')
        : editing
          ? t('health_entries.trackers.weight_logged')
          : weightValue !== null
            ? t('health_entries.trackers.weight_last')
            : t('health_entries.trackers.log_weight');
    const water = formatAmount(wellness.water_ml, locale);
    const waterGoal = formatAmount(wellness.water_goal_ml, locale);

    return (
        <div className="grid grid-cols-2 gap-3">
            <section
                aria-labelledby="water-heading"
                className="flex min-w-0 flex-col gap-3"
            >
                <h2
                    id="water-heading"
                    className="text-xl font-semibold tracking-tight"
                >
                    {t('health_entries.trackers.water_heading')}
                </h2>
                <button
                    type="button"
                    onClick={() =>
                        setSheet((current) => ({
                            key: current.key + 1,
                            open: true,
                        }))
                    }
                    aria-label={t('health_entries.trackers.water_label', {
                        value: water,
                        goal: waterGoal,
                    })}
                    className={cn(
                        CARD,
                        'transition-colors outline-none hover:bg-accent/60 focus-visible:ring-[3px] focus-visible:ring-primary/50',
                    )}
                >
                    <span className="flex min-w-0 items-center gap-2">
                        <GlassWater
                            className={cn('size-6 shrink-0', WATER_TONE.icon)}
                            aria-hidden="true"
                        />
                        <span className="truncate text-sm text-muted-foreground">
                            {isToday
                                ? t('health_entries.trackers.water_today')
                                : t('health_entries.trackers.water_logged')}
                        </span>
                    </span>
                    <span
                        className="flex w-full flex-col gap-3"
                        aria-hidden="true"
                    >
                        <span className="flex flex-wrap items-baseline gap-x-0.5">
                            <span className="text-3xl font-bold tracking-tight tabular-nums">
                                {water}
                            </span>
                            <span className="text-sm text-muted-foreground tabular-nums">
                                {t('health_entries.logbook.goal_of', {
                                    value: waterGoal,
                                    unit: '',
                                })}
                            </span>
                        </span>
                        <Progress
                            value={
                                wellness.water_goal_ml > 0
                                    ? (wellness.water_ml /
                                          wellness.water_goal_ml) *
                                      100
                                    : 0
                            }
                            className={cn('h-2', WATER_TONE.track)}
                            indicatorClassName={WATER_TONE.indicator}
                        />
                    </span>
                </button>
            </section>
            <section
                aria-labelledby="weight-heading"
                className="flex min-w-0 flex-col gap-3"
            >
                <h2
                    id="weight-heading"
                    className="text-xl font-semibold tracking-tight"
                >
                    {weightLabel}
                </h2>
                <button
                    type="button"
                    onClick={() => setWeightOpen(true)}
                    aria-haspopup="dialog"
                    aria-labelledby="weight-heading weight-status weight-value"
                    className={cn(
                        CARD,
                        'flex-1 transition-colors outline-none hover:bg-accent/60 focus-visible:ring-[3px] focus-visible:ring-primary/50',
                    )}
                >
                    <span className="flex w-full items-center gap-2">
                        <Scale
                            className="size-6 shrink-0 text-violet-600 dark:text-violet-400"
                            aria-hidden="true"
                        />
                        <span
                            id="weight-status"
                            className="text-sm text-muted-foreground"
                        >
                            {status}
                        </span>
                    </span>
                    <span
                        id="weight-value"
                        className="flex w-full flex-wrap items-baseline gap-1"
                    >
                        <span className="text-3xl font-bold tracking-tight tabular-nums">
                            {weightValue ?? '—'}
                        </span>
                        <span className="text-sm text-muted-foreground">
                            {t(`onboarding.biometrics.unit_${unit}`)}
                        </span>
                        {editing ? (
                            <Pencil
                                className="ml-auto size-4 self-center text-muted-foreground"
                                aria-hidden="true"
                            />
                        ) : (
                            <Plus
                                className="ml-auto size-5 self-center text-muted-foreground"
                                aria-hidden="true"
                            />
                        )}
                    </span>
                </button>
            </section>
            <WeightSheet
                date={date}
                weight={weight}
                open={weightOpen}
                onClose={() => setWeightOpen(false)}
            />
            <WaterSheet
                key={`${date}:${sheet.key}`}
                open={sheet.open}
                onClose={() =>
                    setSheet((current) => ({ ...current, open: false }))
                }
                date={date}
                wellness={wellness}
            />
        </div>
    );
}
