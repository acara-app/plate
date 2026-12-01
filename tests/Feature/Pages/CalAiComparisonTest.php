<?php

declare(strict_types=1);

it('compares Snap to Track with Cal AI using the current plan prices', function (string $route): void {
    $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('Cal AI')
        ->assertSee('2 free scans')
        ->assertSee('US$2.99');
})->with(['snap-to-track-vs-cal-ai', 'cal-ai-alternatives']);
