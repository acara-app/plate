<?php

declare(strict_types=1);

namespace App\Http\Controllers\HealthEntry;

use App\Actions\DispatchAggregateUserUtcDatesAction;
use App\Actions\UpdateHealthSampleAction;
use App\Enums\HealthEntrySource;
use App\Http\Requests\HealthEntryRequest;
use App\Models\HealthSyncSample;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

final readonly class UpdateHealthEntryController
{
    public function __construct(
        private UpdateHealthSampleAction $updateHealthSample,
        private DispatchAggregateUserUtcDatesAction $dispatchAggregateUserUtcDates,
        #[CurrentUser()] private User $currentUser,
    ) {}

    public function __invoke(HealthEntryRequest $request, HealthSyncSample $healthSyncSample): RedirectResponse
    {
        Gate::authorize('update', $healthSyncSample);
        $healthSyncSample->setRelation('user', $this->currentUser);
        $previousUtcDate = $healthSyncSample->measured_at->copy()->utc()->toDateString();

        $metadata = HealthSyncSample::firstMetadataIn($healthSyncSample->groupMembers(), 'snap_to_track');
        $healthData = $request->healthLogData(is_array($metadata) ? $metadata : []);

        $updatedSample = $this->updateHealthSample->handle($healthSyncSample, $healthData, HealthEntrySource::Web, $request->confirmedWeightKg());

        $this->dispatchAggregateUserUtcDates->handle(
            $this->currentUser,
            [
                $previousUtcDate,
                $updatedSample->measured_at->copy()->utc()->toDateString(),
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('common.saved')]);

        return back();
    }
}
