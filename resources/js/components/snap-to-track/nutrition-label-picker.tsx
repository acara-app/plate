import { cn } from '@/lib/utils';
import { Camera, ImagePlus, RotateCcw, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

const GLASS = 'bg-black/55 text-white backdrop-blur-md';

const CONTROL = cn(
    'flex h-11 shrink-0 cursor-pointer touch-manipulation items-center justify-center gap-2 rounded-full text-sm font-medium transition-[scale,background-color] duration-150 ease-out outline-none select-none [-webkit-tap-highlight-color:transparent] [-webkit-touch-callout:none] hover:bg-black/70 focus-visible:ring-2 focus-visible:ring-white/80 active:scale-[0.97] motion-reduce:transition-none',
    GLASS,
);

export function NutritionLabelPicker({
    photo,
    onTakePhoto,
    onChoosePhoto,
    onRemove,
}: {
    photo: File | null;
    onTakePhoto: (trigger: HTMLButtonElement) => void;
    onChoosePhoto: () => void;
    onRemove: () => void;
}) {
    const { t } = useTranslation('common');
    const [preview, setPreview] = useState<string | null>(null);
    const attached = photo !== null;
    const cameraLabel = t(
        attached
            ? 'snap_to_track.index.retake_label_photo'
            : 'snap_to_track.index.take_label_photo',
    );
    const galleryLabel = t(
        attached
            ? 'snap_to_track.index.replace_label_photo'
            : 'snap_to_track.index.choose_label_photo',
    );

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
        <div className="@container absolute inset-x-3 top-3 duration-300 motion-safe:animate-in motion-safe:fade-in motion-safe:zoom-in-95">
            <div
                role="group"
                aria-label={t('chat.attachment.nutrition_label')}
                aria-describedby="snap-label-description"
                className="flex gap-1.5"
            >
                {attached && (
                    <span
                        data-test="snap-label-preview"
                        className={cn(
                            'flex h-11 min-w-0 items-center gap-2 rounded-full p-1.5 text-sm font-medium @min-[23rem]:pr-4',
                            GLASS,
                        )}
                    >
                        {preview && (
                            <img
                                src={preview}
                                alt=""
                                className="size-8 shrink-0 rounded-full bg-white/10 object-cover"
                            />
                        )}
                        <span className="truncate @max-[23rem]:sr-only">
                            {t('chat.attachment.nutrition_label')}
                        </span>
                    </span>
                )}
                <button
                    type="button"
                    aria-haspopup="dialog"
                    aria-label={cameraLabel}
                    title={attached ? cameraLabel : undefined}
                    onClick={(event) => onTakePhoto(event.currentTarget)}
                    className={cn(
                        CONTROL,
                        attached ? 'w-11' : 'min-w-0 pr-4 pl-3.5',
                    )}
                >
                    {attached ? (
                        <RotateCcw className="size-4" aria-hidden="true" />
                    ) : (
                        <Camera
                            className="size-4 shrink-0"
                            aria-hidden="true"
                        />
                    )}
                    {!attached && (
                        <span className="truncate">{cameraLabel}</span>
                    )}
                </button>
                <button
                    type="button"
                    aria-label={galleryLabel}
                    title={galleryLabel}
                    onClick={onChoosePhoto}
                    className={cn(CONTROL, 'w-11')}
                >
                    <ImagePlus className="size-4" aria-hidden="true" />
                </button>
                {attached && (
                    <button
                        type="button"
                        aria-label={t('snap_to_track.index.remove_label_photo')}
                        title={t('snap_to_track.index.remove_label_photo')}
                        onClick={onRemove}
                        className={cn(CONTROL, 'w-11')}
                    >
                        <X className="size-4" aria-hidden="true" />
                    </button>
                )}
                <span id="snap-label-description" className="sr-only">
                    {t('snap_to_track.index.label_photo_hint')}
                </span>
            </div>
        </div>
    );
}
