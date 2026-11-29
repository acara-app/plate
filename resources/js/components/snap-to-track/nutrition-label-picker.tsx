import { NUTRITION_LABEL_TYPES } from '@/lib/snap-to-track-photo';
import { FilePlus2, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

export function NutritionLabelPicker({
    photo,
    onChange,
    error,
}: {
    photo: File | null;
    onChange: (file: File | null) => void;
    error?: string;
}) {
    const { t } = useTranslation('common');
    const [preview, setPreview] = useState<string | null>(null);

    useEffect(() => {
        if (!photo) {
            setPreview(null);
            return;
        }

        const url = URL.createObjectURL(photo);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [photo]);

    return (
        <div className="rounded-2xl border bg-card text-card-foreground">
            <div className="flex items-center gap-1 p-1">
                <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-xl p-2 focus-within:ring-2 focus-within:ring-ring hover:bg-muted">
                    <input
                        id="snap-nutrition-label"
                        type="file"
                        accept={NUTRITION_LABEL_TYPES.join(',')}
                        className="sr-only"
                        aria-labelledby="snap-label-title"
                        aria-invalid={!!error}
                        aria-describedby={
                            error
                                ? 'snap-label-error'
                                : 'snap-label-description'
                        }
                        onChange={(event) => {
                            const file = event.currentTarget.files?.[0];
                            if (file) {
                                onChange(file);
                            }
                            event.currentTarget.value = '';
                        }}
                    />
                    <span className="flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted text-muted-foreground">
                        {photo && preview ? (
                            <img
                                src={preview}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <FilePlus2 className="size-5" aria-hidden="true" />
                        )}
                    </span>
                    <span className="min-w-0">
                        <span
                            id="snap-label-title"
                            className="block text-sm font-semibold"
                        >
                            {t(
                                photo
                                    ? 'health_entries.detail.printed_nutrition'
                                    : 'snap_to_track.index.label_photo',
                            )}
                        </span>
                        <span
                            id="snap-label-description"
                            className="block text-xs [overflow-wrap:anywhere] text-muted-foreground"
                        >
                            {photo?.name ??
                                t('snap_to_track.index.label_photo_hint')}
                        </span>
                    </span>
                </label>
                {photo && (
                    <button
                        type="button"
                        aria-label={t('snap_to_track.index.remove_label_photo')}
                        onClick={() => onChange(null)}
                        className="mr-1 flex size-10 shrink-0 items-center justify-center rounded-full text-muted-foreground hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <X className="size-4" aria-hidden="true" />
                    </button>
                )}
            </div>
            {error && (
                <p
                    id="snap-label-error"
                    role="alert"
                    className="px-3 pb-2 text-sm text-destructive"
                >
                    {error}
                </p>
            )}
        </div>
    );
}
