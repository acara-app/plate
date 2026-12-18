<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\ResolvePendingMeal;
use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Contracts\Billing\OffersSubscriptions;
use App\Contracts\Services\StripeServiceContract;
use App\Data\Billing\PhotoAnalysisContext;
use App\Enums\SnapFunnelStage;
use App\Models\PlanPurchase;
use App\Models\SubscriptionProduct;
use App\Services\Billing\SnapFunnel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Cashier\Subscription;
use Laravel\Cashier\SubscriptionItem;

final readonly class CashierShowSubscriptionController
{
    public function __construct(private StripeServiceContract $stripeService, private SnapFunnel $funnel, private ResolvePendingMeal $resolvePendingMeal) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $products = SubscriptionProduct::query()->orderBy('price')->orderBy('id')->get();

        /** @var Subscription|null $currentSubscription */
        /** @phpstan-ignore-next-line argument.type */
        $currentSubscription = $user?->subscriptions()->get()->first(fn (Subscription $subscription): bool => $subscription->valid());

        $currentProduct = null;
        $isYearly = false;

        if ($currentSubscription) {
            /** @var SubscriptionItem|null $subscriptionItem */
            $subscriptionItem = $currentSubscription->items()->first();

            if ($subscriptionItem) {
                $stripePriceId = $subscriptionItem->stripe_price;

                $currentProduct = $products->first(function (SubscriptionProduct $product) use ($stripePriceId, &$isYearly): bool {
                    if ($product->stripe_price_id === $stripePriceId) {
                        $isYearly = false;

                        return true;
                    }

                    if ($product->yearly_stripe_price_id === $stripePriceId) {
                        $isYearly = true;

                        return true;
                    }

                    return false;
                });
            }
        }

        $hasIncompletePayment = $user !== null && $currentSubscription !== null && $this->stripeService->hasIncompletePayment($user, $currentSubscription->type);

        $incompletePaymentUrl = null;
        if ($currentSubscription !== null && $hasIncompletePayment) {
            $incompletePaymentUrl = $this->stripeService->getIncompletePaymentUrl($currentSubscription);
        }

        $offers = resolve(OffersSubscriptions::class);
        $availableProducts = $products->where('price', '>', 0)->filter($offers->available(...))->map($offers->present(...))->values();
        $fromPricing = $request->routeIs('checkout.subscription') && $request->query->has('plan');
        $allowance = resolve(ManagesPhotoAnalyses::class)->entitlement($user, PhotoAnalysisContext::guestId($request));

        $showPack = $currentSubscription === null && $allowance->offersScanPack(fromPricing: true);
        $slug = $request->query('plan');
        $packSelected = $fromPricing && $slug === 'scan-pack';

        if ($packSelected) {
            abort_unless($showPack, 404);
            $request->session()->forget('checkout.selected_product');
            $this->funnel->recordOffer('pricing:scan-pack', 'pricing', PlanPurchase::SCAN_PACK, $allowance->freeScansUsed());
        } elseif ($fromPricing) {
            $product = is_string($slug) && $slug !== '' ? $availableProducts->firstWhere('plan', $slug) : null;
            abort_unless($product instanceof SubscriptionProduct, 404);

            $request->session()->put('checkout.selected_product', $product->id);
            $this->funnel->recordOffer("pricing:{$product->id}", 'pricing', $product->name, $allowance->freeScansUsed());
        }

        $returningFromCheckout = $request->routeIs('checkout.success');
        $checkoutAttempt = $request->session()->get('checkout.started');
        $checkoutAttempt = is_string($checkoutAttempt) ? $checkoutAttempt : 'unknown';

        if ($returningFromCheckout) {
            $this->funnel->record(SnapFunnelStage::CheckoutReturned, $checkoutAttempt, ['entitlement' => $allowance->mode === 'premium' ? 'active' : 'pending']);
        }

        $checkoutCancelled = $request->routeIs('checkout.cancel');

        if ($checkoutCancelled) {
            $this->funnel->record(SnapFunnelStage::CheckoutCancelled, $checkoutAttempt);
        }

        if ($returningFromCheckout && $allowance->mode === 'premium' && $request->session()->pull('checkout.started')) {
            Inertia::flash('analytics', ['name' => 'member_checkout_returned', 'properties' => ['source' => 'checkout']]);
        }

        $premiumNotYetActive = $allowance->enabled ? $allowance->mode !== 'premium' : $currentSubscription === null;
        $paymentPending = $returningFromCheckout && $request->session()->has('checkout.started') && $premiumNotYetActive;
        $draftToken = $request->session()->get('snap_to_track.result.draft');
        $meal = $user !== null && is_string($draftToken) ? $this->resolvePendingMeal->handle($draftToken, $user) : null;
        $meal = $meal?->expired === true && ! $returningFromCheckout ? null : $meal;

        if (! $premiumNotYetActive) {
            $request->session()->forget('checkout.open');
        }

        return Inertia::render('checkout/show-subscription-product', [
            'products' => $availableProducts,
            'showPack' => $showPack,
            'packSelected' => $packSelected,
            'freeScansRemaining' => $allowance->mode === 'trial' && $currentSubscription === null ? $allowance->remaining : null,
            'fromPricing' => $fromPricing,
            'isGuest' => $user === null,
            'paymentPending' => $paymentPending,
            'checkoutCancelled' => $checkoutCancelled,
            'emailVerified' => $user?->hasVerifiedEmail() === true,
            'meal' => $meal?->toArray(),
            'continueToMeal' => $returningFromCheckout && ! $premiumNotYetActive && $meal?->saveUrl !== null,
            'selectedProductId' => $request->session()->get('checkout.selected_product'),
            'planActive' => ! $paymentPending && $allowance->mode === 'premium',
            'currentSubscription' => $currentSubscription ? [
                'id' => $currentSubscription->id,
                'type' => $currentSubscription->type,
                'type_display' => $user?->subscriptionDisplayName(),
                'stripe_status' => $currentSubscription->stripe_status,
                'stripe_price' => $currentSubscription->stripe_price,
                'quantity' => $currentSubscription->quantity,
                'trial_ends_at' => $currentSubscription->trial_ends_at,
                'ends_at' => $currentSubscription->ends_at,
                'created_at' => $currentSubscription->created_at,
                'on_trial' => $currentSubscription->onTrial(),
                'cancelled' => $currentSubscription->canceled(),
                'on_grace_period' => $currentSubscription->onGracePeriod(),
                'active' => $currentSubscription->active(),
                'product_name' => $currentProduct?->name,
                'is_yearly' => $isYearly,
            ] : null,
            'billingPortalUrl' => $user?->stripe_id ? route('billing.portal') : null,
            'hasIncompletePayment' => $hasIncompletePayment,
            'incompletePaymentUrl' => $incompletePaymentUrl,
        ]);
    }
}
