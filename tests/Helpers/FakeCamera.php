<?php

declare(strict_types=1);

namespace Tests\Helpers;

final class FakeCamera
{
    public static function install(): string
    {
        return <<<'JS'
            (() => {
                navigator.mediaDevices.getUserMedia = async () => {
                    if (window.cameraDenied) {
                        throw new DOMException('Denied', 'NotAllowedError');
                    }
                    const [width, height] = window.cameraFrame ?? [640, 480];
                    const canvas = Object.assign(document.createElement('canvas'), { width, height });
                    const context = canvas.getContext('2d');
                    const paint = () => {
                        context.fillStyle = '#f4f1ea';
                        context.fillRect(0, 0, width, height);
                    };
                    paint();
                    setInterval(paint, 100);
                    return canvas.captureStream(10);
                };
                return true;
            })()
            JS;
    }
}
