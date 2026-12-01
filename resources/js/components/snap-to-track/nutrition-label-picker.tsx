import { cn } from '@/lib/utils';
import { RotateCcw, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';

const PRESSABLE =
    'cursor-pointer touch-manipulation outline-none select-none [-webkit-tap-highlight-color:transparent] disabled:pointer-events-none disabled:opacity-50';

function LabelIcon({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className={className}
        >
            <rect x="5" y="3" width="14" height="18" rx="2.5" />
            <path d="M9 8h6" />
            <path d="M9 12h6" />
            <path d="M9 16h3" />
        </svg>
    );
}

export function NutritionLabelPicker({
    photo,
    disabled = false,
    onTakePhoto,
    onRemove,
    className,
}: {
    photo: File | null;
    disabled?: boolean;
    onTakePhoto: (trigger: HTMLButtonElement) => void;
    onRemove: () => void;
    className?: string;
}) {
    const { t } = useTranslation('common');
    const cameraRef = useRef<HTMLButtonElement>(null);
    const [preview, setPreview] = useState<string | null>(null);
    const attached = photo !== null;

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
            className={cn(
                '@container relative overflow-hidden rounded-[1.25rem] bg-white/10',
                className,
            )}
        >
            <span id="snap-label-title" className="sr-only">
                {t('snap_to_track.index.label_photo')}
            </span>
            <span id="snap-label-description" className="sr-only">
                {t('snap_to_track.index.label_photo_hint')}
            </span>
            <button
                ref={cameraRef}
                type="button"
                aria-haspopup="dialog"
                aria-label={t(
                    attached
                        ? 'snap_to_track.index.retake_label_photo'
                        : 'snap_to_track.index.take_label_photo',
                )}
                disabled={disabled}
                onClick={(event) => onTakePhoto(event.currentTarget)}
                className={cn(
                    'flex size-full flex-col items-center justify-center gap-2 rounded-[1.25rem] px-2 text-center transition-[scale,background-color] duration-150 ease-out after:pointer-events-none after:absolute after:inset-0 after:rounded-[1.25rem] hover:bg-white/5 focus-visible:after:ring-2 focus-visible:after:ring-white/80 focus-visible:after:ring-inset active:scale-[0.97] motion-reduce:transition-none @max-[6rem]:gap-1.5 @max-[6rem]:px-1.5',
                    PRESSABLE,
                )}
            >
                {attached ? (
                    <>
                        {preview && (
                            <img
                                data-test="snap-label-preview"
                                src={preview}
                                alt=""
                                className="absolute inset-0 size-full object-cover duration-300 motion-safe:animate-in motion-safe:fade-in motion-safe:zoom-in-105"
                            />
                        )}
                        {!disabled && (
                            <span className="absolute inset-x-0 bottom-0 flex items-center justify-center gap-1.5 bg-linear-to-t from-black/90 via-black/70 to-transparent px-1 pt-10 pb-3 text-[13px] leading-tight font-semibold">
                                <RotateCcw
                                    className="size-3.5 shrink-0 @max-[6rem]:hidden"
                                    aria-hidden="true"
                                />
                                {t('snap_to_track.index.retake')}
                            </span>
                        )}
                    </>
                ) : (
                    <>
                        <span className="relative">
                            <LabelIcon className="size-6" />
                            <span
                                aria-hidden="true"
                                className="absolute -top-1.5 -right-2.5 flex size-4 items-center justify-center rounded-full bg-primary text-[11px] leading-none font-bold text-emerald-950"
                            >
                                +
                            </span>
                        </span>
                        <span className="text-xs leading-tight font-medium text-balance text-white/75 @max-[6rem]:text-[11px]">
                            {t('snap_to_track.index.label_photo')}
                        </span>
                    </>
                )}
            </button>
            {attached && !disabled && (
                <button
                    type="button"
                    aria-label={t('snap_to_track.index.remove_label_photo')}
                    onClick={() => {
                        onRemove();
                        cameraRef.current?.focus();
                    }}
                    className={cn(
                        'absolute top-2 right-2 flex size-8 items-center justify-center rounded-full bg-black/60 text-white backdrop-blur-md transition-[scale,background-color] duration-150 ease-out after:absolute after:-inset-1.5 hover:bg-black/75 focus-visible:ring-2 focus-visible:ring-white/80 active:scale-90 motion-reduce:transition-none',
                        PRESSABLE,
                    )}
                >
                    <X className="size-4" aria-hidden="true" />
                </button>
            )}
        </div>
    );
}
