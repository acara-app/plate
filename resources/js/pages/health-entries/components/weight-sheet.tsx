import StoreDailyWeightController from '@/actions/App/Http/Controllers/HealthEntry/StoreDailyWeightController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { parseDateKey } from '@/lib/format-local-datetime';
import type { DailyWeight } from '@/types/diabetes';
import { Form } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';
import BottomSheet from './bottom-sheet';
import WeightField from './weight-field';

export default function WeightSheet({
    date,
    weight,
    open,
    onClose,
}: {
    date: string;
    weight: DailyWeight;
    open: boolean;
    onClose: () => void;
}) {
    const { t, i18n } = useTranslation('common');
    const editing = weight.logged && !weight.synced;
    const day = parseDateKey(date).toLocaleDateString(i18n.resolvedLanguage, {
        dateStyle: 'long',
    });

    return (
        <BottomSheet
            title={t(
                editing
                    ? 'health_entries.trackers.update_weight'
                    : 'health_entries.trackers.log_weight',
            )}
            description={day}
            open={open}
            onClose={onClose}
        >
            <Form
                {...StoreDailyWeightController.form()}
                options={{ preserveScroll: true }}
                onSuccess={onClose}
                disableWhileProcessing
                className="flex flex-col gap-5 px-5 pt-2 pb-[max(1.5rem,env(safe-area-inset-bottom))]"
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="date" value={date} />
                        <WeightField kg={weight.kg} errors={errors} required />
                        {weight.synced && (
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    'health_entries.trackers.weight_synced_hint',
                                )}
                            </p>
                        )}
                        <InputError message={errors.date} />
                        <Button
                            type="submit"
                            className="h-12 rounded-xl"
                            disabled={processing}
                        >
                            {t(
                                editing
                                    ? 'health_entries.common.update'
                                    : 'health_entries.common.save',
                            )}
                        </Button>
                    </>
                )}
            </Form>
        </BottomSheet>
    );
}
