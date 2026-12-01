<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Billing\PhotoPlanCatalog;
use Illuminate\Contracts\View\View;

final readonly class ShowPricingController
{
    public function __construct(private PhotoPlanCatalog $catalog) {}

    public function __invoke(): View
    {
        $plans = $this->catalog->plansOnSale();

        abort_if($plans === [], 404);

        return view('pricing', [
            'plans' => $plans,
            'freeScans' => config()->integer('acara.snap.free_trial_scans', 2),
        ]);
    }
}
