<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Billing\StartGuestCheckout;
use App\Data\Billing\PhotoAnalysisContext;
use App\Enums\SnapFunnelStage;
use App\Services\Billing\SnapFunnel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class StartScanPackCheckoutController
{
    public function __invoke(Request $request, StartGuestCheckout $checkout, SnapFunnel $funnel): Response
    {
        $guestId = PhotoAnalysisContext::guestId($request);
        abort_if($guestId === null, 404);

        try {
            return Inertia::location($checkout->handle($guestId, 'pricing', scanPack: true));
        } catch (Throwable $exception) {
            report($exception);
            $funnel->record(SnapFunnelStage::CheckoutFailed, 'pricing:scan-pack', ['reason' => 'error']);

            return back()->withErrors(['checkout' => __('common.checkout_subscription.photo_plan.checkout_error')]);
        }
    }
}
