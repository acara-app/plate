import { NUTRITION_LABEL_TYPES } from '@/lib/snap-to-track-photo';
import { cn } from '@/lib/utils';
import { FilePlus2, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

const GLASS = 'bg-black/55 text-white backdrop-blur-md';

const PRESSABLE =
    'cursor-pointer touch-manipulation select-none [-webkit-tap-highlight-color:transparent] [-webkit-touch-callout:none] transition-[scale,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none';

export function NutritionLabelPicker({
    photo,
    onChange,
    errorId,
}: {
    photo: File | null;
    onChange: (file: File | null) => void;
    errorId?: string;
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
        <div className="absolute inset-x-3 top-3 flex gap-1.5 duration-300 motion-safe:animate-in motion-safe:fade-in motion-safe:zoom-in-95">
            <label
                className={cn(
                    'relative flex h-11 min-w-0 items-center gap-2 rounded-full pr-4 text-sm font-medium hover:bg-black/70 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-white/80',
                    photo && preview ? 'pl-1.5' : 'pl-3.5',
                    GLASS,
                    PRESSABLE,
                )}
            >
                <input
                    id="snap-nutrition-label"
                    type="file"
                    accept={NUTRITION_LABEL_TYPES.join(',')}
                    className="sr-only"
                    aria-labelledby="snap-label-title"
                    aria-invalid={!!errorId}
                    aria-describedby={errorId ?? 'snap-label-description'}
                    onChange={(event) => {
                        const file = event.currentTarget.files?.[0];
                        if (file) {
                            onChange(file);
                        }
                        event.currentTarget.value = '';
                    }}
                />
                {photo && preview ? (
                    <img
                        src={preview}
                        alt=""
                        className="size-8 shrink-0 rounded-full bg-white/10 object-cover"
                    />
                ) : (
                    <FilePlus2 className="size-4 shrink-0" aria-hidden="true" />
                )}
                <span id="snap-label-title" className="truncate">
                    {t(
                        photo
                            ? 'chat.attachment.nutrition_label'
                            : 'chat.composer.add_nutrition_label',
                    )}
                </span>
                <span id="snap-label-description" className="sr-only">
                    {t('snap_to_track.index.label_photo_hint')}
                </span>
            </label>
            {photo && (
                <button
                    type="button"
                    aria-label={t('snap_to_track.index.remove_label_photo')}
                    onClick={() => onChange(null)}
                    className={cn(
                        'flex size-11 shrink-0 items-center justify-center rounded-full outline-none hover:bg-black/70 focus-visible:ring-2 focus-visible:ring-white/80',
                        GLASS,
                        PRESSABLE,
                    )}
                >
                    <X className="size-4" aria-hidden="true" />
                </button>
            )}
        </div>
    );
}
