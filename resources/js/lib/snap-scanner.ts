import {
    createMealCameraSession,
    initialMealCameraState,
    type MealCameraSession,
    type MealCameraState,
} from './meal-camera';

interface ScannerMagics {
    $refs: Record<string, HTMLElement | undefined>;
    $dispatch: (event: string, detail?: unknown) => void;
    $nextTick: (callback?: () => void) => Promise<void>;
}

export type SnapPhotoTarget = 'meal' | 'label';

interface SnapScanner {
    open: boolean;
    target: SnapPhotoTarget;
    ratio: number;
    camera: MealCameraState;
    destroy(): void;
    show(target?: SnapPhotoTarget): void;
    close(): void;
    retry(): void;
    playing(): void;
    syncRatio(): void;
    toggleTorch(): void;
    capture(): Promise<void>;
    pick(input: HTMLInputElement): void;
}

export function snapScanner(): SnapScanner &
    ThisType<SnapScanner & ScannerMagics> {
    let session: MealCameraSession | null = null;

    return {
        open: false,
        target: 'meal',
        ratio: 1,
        camera: { ...initialMealCameraState },

        destroy() {
            session?.destroy();
            session = null;
        },

        show(target = 'meal') {
            if (this.open) {
                return;
            }
            this.target = target;
            this.open = true;
            void this.$nextTick(() => {
                const video = this.$refs.video as HTMLVideoElement | undefined;
                if (!this.open || !video || session) {
                    return;
                }
                session = createMealCameraSession(
                    video,
                    (state) => {
                        this.camera = state;
                    },
                    this.target === 'label'
                        ? { frame: 'full', filePrefix: 'label' }
                        : undefined,
                );
                session.open();
            });
        },

        close() {
            this.destroy();
            this.open = false;
            this.camera = { ...initialMealCameraState };
        },

        retry() {
            void session?.start();
        },

        playing() {
            this.syncRatio();
            session?.playing();
        },

        syncRatio() {
            const video = this.$refs.video as HTMLVideoElement | undefined;
            if (video?.videoWidth && video.videoHeight) {
                this.ratio = video.videoWidth / video.videoHeight;
            }
        },

        toggleTorch() {
            void session?.toggleTorch();
        },

        async capture() {
            const photo = await session?.capture();
            if (!photo) {
                return;
            }
            this.close();
            this.$dispatch('snap-photo-picked', { photo, target: this.target });
        },

        pick(input) {
            const photo = input.files?.[0];
            input.value = '';
            if (!photo) {
                return;
            }
            this.close();
            this.$dispatch('snap-photo-picked', { photo, target: this.target });
        },
    };
}
