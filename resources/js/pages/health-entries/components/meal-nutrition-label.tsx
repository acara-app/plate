import type { PrintedNutritionLabel } from '@/types/diabetes';
import { useTranslation } from 'react-i18next';

const nutrients = ['calories', 'carbs', 'protein', 'fat', 'fiber'] as const;

export default function MealNutritionLabel({
    label,
}: {
    label: PrintedNutritionLabel;
}) {
    const { t, i18n } = useTranslation('common');
    const pieces = label.package?.pieces;
    const columns = label.columns ?? [];
    const numbers = new Intl.NumberFormat(i18n.resolvedLanguage, {
        maximumFractionDigits: 20,
    });

    if (pieces == null && columns.length === 0) {
        return null;
    }

    return (
        <section
            aria-labelledby="nutrition-label-heading"
            className="flex flex-col gap-3"
        >
            <h2
                id="nutrition-label-heading"
                className="text-xl font-semibold tracking-tight"
            >
                {t('health_entries.detail.printed_nutrition')}
            </h2>
            {pieces != null && (
                <p className="text-sm text-muted-foreground">
                    {t('health_entries.detail.package_pieces', {
                        pieces: numbers.format(pieces),
                    })}
                </p>
            )}
            {columns.map((column, index) => {
                const title = column.flavor || column.heading_text;
                const flavors = column.shared_flavors ?? [];

                return (
                    <div
                        key={index}
                        className="flex flex-col gap-2 rounded-3xl bg-muted/60 p-5"
                    >
                        {title && <h3 className="font-semibold">{title}</h3>}
                        {flavors.length > 0 && (
                            <p className="text-sm">
                                {t('health_entries.detail.shared_flavors', {
                                    flavors: flavors.join(', '),
                                })}
                            </p>
                        )}
                        <p className="text-sm text-muted-foreground">
                            {column.basis_text ||
                                t('health_entries.detail.unknown_label_basis')}
                        </p>
                        <dl className="flex flex-col gap-1 text-sm">
                            {nutrients.map((key) => {
                                const value = column.nutrients[key];
                                if (value == null) return null;

                                return (
                                    <div
                                        key={key}
                                        className="flex items-baseline justify-between gap-4"
                                    >
                                        <dt>
                                            {t(
                                                `health_entries.nutrition.${key}`,
                                            )}
                                        </dt>
                                        <dd className="font-medium tabular-nums">
                                            {numbers.format(value)}{' '}
                                            {t(
                                                key === 'calories'
                                                    ? 'health_entries.nutrition.kcal'
                                                    : 'health_entries.nutrition.grams_unit',
                                            )}
                                        </dd>
                                    </div>
                                );
                            })}
                        </dl>
                    </div>
                );
            })}
        </section>
    );
}
