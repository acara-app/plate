<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Data\Billing\PhotoAnalysisContext;
use App\Services\Billing\PhotoPlanCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final readonly class ShowPricingController
{
    public function __construct(private PhotoPlanCatalog $catalog) {}

    public function __invoke(Request $request, ManagesPhotoAnalyses $analyses): View
    {
        $plans = $this->catalog->plansOnSale();

        abort_if($plans === [], 404);

        return view('pricing', [
            'plans' => $plans,
            'showPack' => $analyses->entitlement($request->user(), PhotoAnalysisContext::guestId($request))->offersScanPack(fromPricing: true),
            'freeScans' => config()->integer('acara.snap.free_trial_scans', 2),
        ]);
    }
}
