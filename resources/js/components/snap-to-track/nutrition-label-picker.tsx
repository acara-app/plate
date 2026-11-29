import { Camera, ImagePlus, RotateCcw } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

const CONTROL =
    'flex min-h-11 min-w-0 items-center justify-center gap-2 rounded-full bg-white/10 px-2 py-1 text-sm leading-tight font-medium text-white hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-white/80';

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
        <div
            role="group"
            aria-labelledby="snap-label-title"
            aria-describedby="snap-label-description"
            className="flex flex-col gap-1 border-t border-white/15 pt-2"
        >
            <div className="flex min-w-0 items-center gap-2">
                {preview && (
                    <img
                        data-test="snap-label-preview"
                        src={preview}
                        alt=""
                        className="size-9 shrink-0 rounded-lg object-cover"
                    />
                )}
                <span
                    id="snap-label-title"
                    className="min-w-0 flex-1 text-sm leading-tight font-medium text-white/80"
                >
                    {t('snap_to_track.index.label_photo')}
                </span>
                {attached && (
                    <button
                        type="button"
                        aria-label={t('snap_to_track.index.remove_label_photo')}
                        onClick={onRemove}
                        className="min-h-11 shrink-0 rounded-lg px-2 text-sm text-white/80 underline underline-offset-4 hover:text-white focus-visible:ring-2 focus-visible:ring-white/80"
                    >
                        {t('remove')}
                    </button>
                )}
            </div>
            <div className="grid grid-cols-2 gap-2">
                <button
                    type="button"
                    aria-haspopup="dialog"
                    aria-label={cameraLabel}
                    onClick={(event) => onTakePhoto(event.currentTarget)}
                    className={CONTROL}
                >
                    {attached ? (
                        <RotateCcw
                            className="size-4 shrink-0"
                            aria-hidden="true"
                        />
                    ) : (
                        <Camera
                            className="size-4 shrink-0"
                            aria-hidden="true"
                        />
                    )}
                    {attached ? t('snap_to_track.index.retake') : cameraLabel}
                </button>
                <button
                    type="button"
                    aria-label={galleryLabel}
                    onClick={onChoosePhoto}
                    className={CONTROL}
                >
                    <ImagePlus className="size-4 shrink-0" aria-hidden="true" />
                    {t('snap_to_track.index.label_gallery')}
                </button>
            </div>
            <span id="snap-label-description" className="sr-only">
                {t('snap_to_track.index.label_photo_hint')}
            </span>
        </div>
    );
}
