<?php

declare(strict_types=1);

namespace App\Http\Controllers\HealthEntry;

use App\Actions\DispatchAggregateUserUtcDatesAction;
use App\Actions\RecordDailyWeight;
use App\Http\Requests\StoreDailyWeightRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

final readonly class StoreDailyWeightController
{
    public function __construct(
        private RecordDailyWeight $recordDailyWeight,
        private DispatchAggregateUserUtcDatesAction $dispatchAggregateUserUtcDates,
        #[CurrentUser()] private User $currentUser,
    ) {}

    public function __invoke(StoreDailyWeightRequest $request): RedirectResponse
    {
        $sample = $this->recordDailyWeight->handle(
            $this->currentUser,
            $request->selectedDay(),
            $request->float('weight'),
            $request->weightUnit(),
            $request->confirmedWeightKg(),
        );

        $this->dispatchAggregateUserUtcDates->handle($this->currentUser, [$sample->measured_at->copy()->utc()->toDateString()]);

        return back();
    }
}
