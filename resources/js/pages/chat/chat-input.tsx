import { CameraCaptureDialog } from '@/components/snap-to-track/camera-capture-dialog';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import {
    NUTRITION_LABEL_TYPES,
    supportsLabelAnalysis,
} from '@/lib/snap-to-track-photo';
import { cn, generateUUID } from '@/lib/utils';
import type { FileUIPart } from 'ai';
import {
    ArrowUp,
    Camera,
    ImagePlus,
    LoaderCircle,
    RotateCcw,
    Square,
    X,
    type LucideIcon,
} from 'lucide-react';
import {
    forwardRef,
    useEffect,
    useId,
    useImperativeHandle,
    useRef,
    useState,
    type Ref,
} from 'react';
import { useTranslation } from 'react-i18next';

interface Props {
    onSubmit: (message: string, files?: FileUIPart[]) => void;
    onStop?: () => void;
    onInputChange?: (value: string) => void;
    className?: string;
    surfaceClassName?: string;
    disabled?: boolean;
    initialMessage?: string | null;
    isLoading?: boolean;
    placeholder?: string;
}

export interface ChatInputHandle {
    setMessage: (text: string) => void;
    focus: () => void;
}

const MAX_TEXTAREA_HEIGHT = 240;

const FOCUS_RING =
    'focus-visible:ring-2 focus-visible:ring-emerald-600 dark:focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none';

const PRESSABLE =
    'touch-manipulation select-none [-webkit-tap-highlight-color:transparent] transition-[scale,background-color,color] duration-150 ease-out active:scale-90';

function readFileAsDataURL(
    file: File,
    reader = new FileReader(),
): Promise<FileUIPart> {
    return new Promise((resolve, reject) => {
        reader.onload = () => {
            resolve({
                type: 'file',
                mediaType: file.type,
                url: reader.result as string,
                filename: file.name,
            });
        };
        reader.onabort = reject;
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
}

function PhotoPreview({
    file,
    caption,
    disabled,
    onRemove,
}: {
    file: FileUIPart;
    caption?: string;
    disabled: boolean;
    onRemove: () => void;
}) {
    const { t } = useTranslation('common');
    const name = file.filename ?? t('chat.attachment.photo');

    return (
        <li
            className={cn(
                'relative flex min-w-0 items-center gap-2 duration-200 motion-safe:animate-in motion-safe:fade-in-0 motion-safe:zoom-in-95',
                caption && 'flex-1',
            )}
        >
            <img
                src={file.url}
                alt={name}
                className="size-11 shrink-0 rounded-xl bg-muted object-cover"
            />
            <div
                className={
                    caption ? 'flex min-w-0 flex-col items-start' : 'contents'
                }
            >
                {caption && (
                    <span className="text-xs leading-tight font-medium text-foreground">
                        {caption}
                    </span>
                )}
                <button
                    type="button"
                    disabled={disabled}
                    onClick={onRemove}
                    aria-label={t('chat.composer.remove_photo', {
                        name: caption ?? name,
                    })}
                    className={cn(
                        'cursor-pointer disabled:pointer-events-none disabled:opacity-50',
                        caption
                            ? 'min-h-11 rounded-md text-xs font-medium text-muted-foreground underline underline-offset-2 hover:text-foreground'
                            : 'absolute -top-1.5 -right-1.5 flex size-6 items-center justify-center rounded-full bg-foreground text-background shadow-xs after:absolute after:-inset-2.5',
                        PRESSABLE,
                        FOCUS_RING,
                    )}
                >
                    {caption ? (
                        t('remove')
                    ) : (
                        <X className="size-3.5" aria-hidden="true" />
                    )}
                </button>
            </div>
        </li>
    );
}

function LabelSourceButton({
    ref,
    label,
    icon: Icon,
    text = label,
    opensDialog = false,
    disabled,
    onClick,
}: {
    ref?: Ref<HTMLButtonElement>;
    label: string;
    icon: LucideIcon;
    text?: string;
    opensDialog?: boolean;
    disabled: boolean;
    onClick: () => void;
}) {
    return (
        <button
            ref={ref}
            type="button"
            aria-haspopup={opensDialog ? 'dialog' : undefined}
            aria-label={label}
            disabled={disabled}
            onClick={onClick}
            className={cn(
                'inline-flex min-h-11 min-w-0 flex-1 cursor-pointer items-center justify-center gap-2 rounded-full bg-foreground/[0.06] px-2 py-1.5 text-sm leading-tight font-medium text-foreground hover:bg-foreground/10 disabled:pointer-events-none disabled:opacity-50',
                PRESSABLE,
                'active:scale-[0.97]',
                FOCUS_RING,
            )}
        >
            <Icon
                className="size-4 shrink-0 text-emerald-700 dark:text-emerald-400"
                aria-hidden="true"
            />
            <span>{text}</span>
        </button>
    );
}

const ChatInput = forwardRef<ChatInputHandle, Props>(function ChatInput(
    {
        className,
        surfaceClassName,
        onSubmit,
        onStop,
        onInputChange,
        disabled = false,
        initialMessage = null,
        isLoading = false,
        placeholder,
    },
    ref,
) {
    const { t } = useTranslation('common');
    const hintId = useId();
    const [message, setMessage] = useState(initialMessage ?? '');
    const [selectedFiles, setSelectedFiles] = useState<
        { id: string; part: FileUIPart; supportsLabel: boolean }[]
    >([]);
    const [labelPhoto, setLabelPhoto] = useState<FileUIPart | null>(null);
    const [readingPhotos, setReadingPhotos] = useState(false);
    const [readingLabel, setReadingLabel] = useState(false);
    const [photoError, setPhotoError] = useState<string | null>(null);
    const [labelCameraOpen, setLabelCameraOpen] = useState(false);
    const fileInputRef = useRef<HTMLInputElement>(null);
    const labelInputRef = useRef<HTMLInputElement>(null);
    const labelCameraRef = useRef<HTMLButtonElement>(null);
    const labelReaderRef = useRef<FileReader | null>(null);
    const textareaRef = useRef<HTMLTextAreaElement>(null);

    useImperativeHandle(
        ref,
        () => ({
            setMessage: (text: string) => setMessage(text),
            focus: () => textareaRef.current?.focus(),
        }),
        [],
    );

    const hasContent = message.trim() !== '' || selectedFiles.length > 0;
    const busy = disabled || readingPhotos || readingLabel;
    const canSend = hasContent && !busy && !isLoading;
    const showStop = isLoading && onStop !== undefined;

    useEffect(() => {
        const textarea = textareaRef.current;

        if (!textarea) {
            return;
        }

        textarea.style.height = 'auto';
        textarea.style.height = `${Math.min(textarea.scrollHeight, MAX_TEXTAREA_HEIGHT)}px`;
    }, [message]);

    const handleSubmit = () => {
        if (!canSend) {
            return;
        }

        const text =
            message.trim() ||
            t(
                labelPhoto
                    ? 'chat.composer.meal_label_prompt'
                    : 'chat.composer.photo_prompt',
            );
        const fileParts: FileUIPart[] = labelPhoto
            ? [
                  {
                      ...selectedFiles[0].part,
                      providerMetadata: { plate: { role: 'meal_photo' } },
                  },
                  {
                      ...labelPhoto,
                      providerMetadata: { plate: { role: 'nutrition_label' } },
                  },
              ]
            : selectedFiles.map((file) => file.part);

        onSubmit(text, fileParts.length > 0 ? fileParts : undefined);
        setMessage('');
        setSelectedFiles([]);
        setLabelPhoto(null);
        setPhotoError(null);
    };

    const handleKeyDown = (event: React.KeyboardEvent<HTMLTextAreaElement>) => {
        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.nativeEvent.isComposing
        ) {
            event.preventDefault();
            handleSubmit();
        }
    };

    const handleFileSelect = async (
        event: React.ChangeEvent<HTMLInputElement>,
    ) => {
        const files = Array.from(event.target.files ?? []);
        event.target.value = '';

        if (files.length === 0) {
            return;
        }

        setPhotoError(null);
        setReadingPhotos(true);
        try {
            const attachments = await Promise.all(
                files.map(async (file) => ({
                    id: generateUUID(),
                    part: await readFileAsDataURL(file),
                    supportsLabel: supportsLabelAnalysis(file),
                })),
            );
            setSelectedFiles((previous) => [...previous, ...attachments]);
            textareaRef.current?.focus();
        } catch {
            setPhotoError(t('chat.composer.photo_read_failed'));
        } finally {
            setReadingPhotos(false);
        }
    };

    const attachLabel = async (file: File) => {
        setLabelCameraOpen(false);

        if (!supportsLabelAnalysis(file)) {
            setPhotoError(t('chat.composer.label_file_requirements'));
            return;
        }

        const reader = new FileReader();
        labelReaderRef.current = reader;
        setPhotoError(null);
        setReadingLabel(true);
        try {
            const part = await readFileAsDataURL(file, reader);
            if (reader === labelReaderRef.current) {
                setLabelPhoto(part);
                textareaRef.current?.focus();
            }
        } catch {
            if (reader === labelReaderRef.current) {
                setPhotoError(t('chat.composer.photo_read_failed'));
            }
        } finally {
            if (reader === labelReaderRef.current) {
                labelReaderRef.current = null;
                setReadingLabel(false);
            }
        }
    };

    const cancelLabelRead = () => {
        const reader = labelReaderRef.current;
        labelReaderRef.current = null;
        reader?.abort();
        setReadingLabel(false);
        textareaRef.current?.focus();
    };

    const requestLabel = (open: () => void) => {
        if (!selectedFiles[0]?.supportsLabel) {
            setPhotoError(t('chat.composer.label_file_requirements'));
            return;
        }

        open();
    };

    const removeFile = (id: string) => {
        setPhotoError(null);
        setLabelPhoto(null);
        setSelectedFiles((previous) =>
            previous.filter((file) => file.id !== id),
        );
        textareaRef.current?.focus();
    };

    return (
        <div
            role="group"
            aria-label={t('chat.composer.label')}
            className={cn('w-full', className)}
        >
            <div
                className={cn(
                    'rounded-[1.75rem] bg-muted/70 p-1.5 transition-[background-color,box-shadow] duration-200 ease-out focus-within:bg-background focus-within:shadow-[0_1px_2px_rgb(0_0_0/0.04),0_14px_32px_-12px_rgb(0_0_0/0.18)] focus-within:ring-2 focus-within:ring-emerald-600/25 dark:bg-muted/60 dark:focus-within:bg-muted dark:focus-within:ring-emerald-400/30',
                    disabled && 'opacity-60',
                    surfaceClassName,
                )}
            >
                {selectedFiles.length > 0 && (
                    <ul
                        aria-label={t('chat.composer.attached', {
                            count: selectedFiles.length + (labelPhoto ? 1 : 0),
                        })}
                        className="flex flex-wrap gap-3 px-2.5 pt-2.5 pb-2"
                    >
                        {selectedFiles.map((file) => (
                            <PhotoPreview
                                key={file.id}
                                file={file.part}
                                caption={
                                    labelPhoto
                                        ? t('snap_to_track.index.upload_label')
                                        : undefined
                                }
                                disabled={busy}
                                onRemove={() => removeFile(file.id)}
                            />
                        ))}
                        {labelPhoto && (
                            <PhotoPreview
                                file={labelPhoto}
                                caption={t('chat.attachment.nutrition_label')}
                                disabled={busy}
                                onRemove={() => {
                                    setLabelPhoto(null);
                                    setPhotoError(null);
                                    textareaRef.current?.focus();
                                }}
                            />
                        )}
                    </ul>
                )}
                {selectedFiles.length === 1 && (
                    <div
                        role="group"
                        aria-label={t('chat.attachment.nutrition_label')}
                        className="flex items-stretch gap-2 px-2 pb-2"
                    >
                        {readingLabel ? (
                            <>
                                <span
                                    role="status"
                                    className="flex min-w-0 flex-1 items-center gap-2 text-sm leading-tight font-medium"
                                >
                                    <LoaderCircle
                                        className="size-4 shrink-0 motion-safe:animate-spin"
                                        aria-hidden="true"
                                    />
                                    {t('chat.composer.preparing_label')}
                                </span>
                                <button
                                    type="button"
                                    onClick={cancelLabelRead}
                                    className={cn(
                                        'min-h-11 shrink-0 cursor-pointer rounded-full border px-3 text-sm font-medium hover:bg-foreground/5',
                                        PRESSABLE,
                                        FOCUS_RING,
                                    )}
                                >
                                    {t('cancel')}
                                </button>
                            </>
                        ) : (
                            <>
                                <LabelSourceButton
                                    ref={labelCameraRef}
                                    label={t(
                                        labelPhoto
                                            ? 'snap_to_track.index.retake_label_photo'
                                            : 'snap_to_track.index.take_label_photo',
                                    )}
                                    icon={labelPhoto ? RotateCcw : Camera}
                                    opensDialog
                                    disabled={busy}
                                    onClick={() =>
                                        requestLabel(() =>
                                            setLabelCameraOpen(true),
                                        )
                                    }
                                />
                                <LabelSourceButton
                                    label={t(
                                        labelPhoto
                                            ? 'snap_to_track.index.replace_label_photo'
                                            : 'snap_to_track.index.choose_label_photo',
                                    )}
                                    text={t(
                                        'snap_to_track.index.label_gallery',
                                    )}
                                    icon={ImagePlus}
                                    disabled={busy}
                                    onClick={() =>
                                        requestLabel(() =>
                                            labelInputRef.current?.click(),
                                        )
                                    }
                                />
                            </>
                        )}
                    </div>
                )}
                {photoError && (
                    <p
                        role="alert"
                        className="px-3 pb-2 text-sm text-destructive"
                    >
                        {photoError}
                    </p>
                )}

                <div className="flex items-end gap-1">
                    <input
                        ref={fileInputRef}
                        type="file"
                        accept="image/*"
                        multiple
                        onChange={handleFileSelect}
                        className="hidden"
                        tabIndex={-1}
                        aria-hidden="true"
                    />
                    <input
                        ref={labelInputRef}
                        type="file"
                        accept={NUTRITION_LABEL_TYPES.join(',')}
                        onChange={(event) => {
                            const file = event.target.files?.[0];
                            event.target.value = '';
                            if (file) {
                                void attachLabel(file);
                            }
                        }}
                        className="hidden"
                        tabIndex={-1}
                        aria-hidden="true"
                    />
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <button
                                type="button"
                                disabled={busy || labelPhoto !== null}
                                onClick={() => fileInputRef.current?.click()}
                                aria-label={t('chat.composer.add_photo')}
                                className={cn(
                                    'inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-foreground/[0.06] hover:text-foreground disabled:cursor-not-allowed disabled:opacity-50',
                                    PRESSABLE,
                                    FOCUS_RING,
                                )}
                            >
                                <ImagePlus
                                    className="size-5"
                                    strokeWidth={1.75}
                                    aria-hidden="true"
                                />
                            </button>
                        </TooltipTrigger>
                        <TooltipContent side="top">
                            {t('chat.composer.add_photo')}
                        </TooltipContent>
                    </Tooltip>

                    <textarea
                        ref={textareaRef}
                        value={message}
                        onChange={(event) => {
                            setMessage(event.target.value);
                            onInputChange?.(event.target.value);
                        }}
                        onKeyDown={handleKeyDown}
                        placeholder={placeholder ?? t('chat.placeholder')}
                        disabled={disabled}
                        aria-label={t('chat.composer.label')}
                        aria-describedby={hintId}
                        enterKeyHint="send"
                        rows={1}
                        className="block max-h-60 min-h-11 min-w-0 flex-1 resize-none bg-transparent px-1 py-2.5 text-base leading-6 text-foreground placeholder:text-muted-foreground focus:outline-none disabled:cursor-not-allowed"
                    />

                    {showStop ? (
                        <button
                            type="button"
                            onClick={onStop}
                            aria-label={t('chat.composer.stop')}
                            className={cn(
                                'inline-flex h-11 shrink-0 cursor-pointer items-center gap-1.5 rounded-full bg-foreground pr-4 pl-3.5 text-sm font-medium text-background hover:bg-foreground/85',
                                PRESSABLE,
                                'active:scale-95',
                                FOCUS_RING,
                            )}
                        >
                            <Square
                                className="size-3 fill-current"
                                aria-hidden="true"
                            />
                            {t('chat.stop')}
                        </button>
                    ) : (
                        <Tooltip>
                            <TooltipTrigger asChild>
                                <button
                                    type="button"
                                    onClick={handleSubmit}
                                    disabled={!canSend}
                                    aria-label={t('chat.composer.send')}
                                    className={cn(
                                        'inline-flex size-11 shrink-0 items-center justify-center rounded-full',
                                        PRESSABLE,
                                        FOCUS_RING,
                                        canSend
                                            ? 'cursor-pointer bg-emerald-600 text-white shadow-[0_6px_16px_-6px_rgb(5_150_105/0.7)] hover:bg-emerald-700 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400'
                                            : 'cursor-not-allowed bg-foreground/[0.07] text-muted-foreground/70 active:scale-100',
                                    )}
                                >
                                    <ArrowUp
                                        className="size-5"
                                        strokeWidth={2.25}
                                        aria-hidden="true"
                                    />
                                </button>
                            </TooltipTrigger>
                            <TooltipContent side="top">
                                {t('chat.composer.send')}
                            </TooltipContent>
                        </Tooltip>
                    )}
                </div>
            </div>

            <span id={hintId} className="sr-only">
                {t('chat.composer.hint')}
            </span>

            <CameraCaptureDialog
                open={labelCameraOpen}
                subject="label"
                onOpenChange={setLabelCameraOpen}
                onCloseAutoFocus={() => {
                    if (document.activeElement !== textareaRef.current) {
                        labelCameraRef.current?.focus();
                    }
                }}
                onCapture={(photo) => void attachLabel(photo)}
                onChoosePhoto={() => labelInputRef.current?.click()}
            />
        </div>
    );
});

export default ChatInput;
