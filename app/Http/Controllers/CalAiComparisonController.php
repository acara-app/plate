<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Billing\PhotoPlanCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

final readonly class CalAiComparisonController
{
    public function __construct(private PhotoPlanCatalog $catalog) {}

    public function compare(): View
    {
        return $this->page('snap-to-track-vs-cal-ai');
    }

    public function alternatives(): View
    {
        return $this->page('cal-ai-alternatives');
    }

    /** @param view-string $view */
    private function page(string $view): View
    {
        $prices = [];
        foreach ($this->catalog->plansOnSale() as $plan) {
            $prices[] = $plan->productName().' costs '.$plan->formattedMonthlyPrice().' a month';
        }

        $freeScans = config()->integer('acara.snap.free_trial_scans', 2);

        return view($view, [
            'freeScanOffer' => $prices === [] ? 'You can scan meals without an account or card.'
                : sprintf('You get %d free %s in total, with no signup or card.', $freeScans, Str::plural('scan', $freeScans)),
            'monthlyPricing' => $prices === [] ? 'No subscription is required.' : implode(' and ', $prices).'.',
            'pricingUrl' => $prices === [] ? null : route('pricing'),
        ]);
    }
}
