<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Contracts\Billing\ManagesGuestCheckout;
use App\Enums\PlanPurchaseClaim;
use App\Models\PlanPurchase;
use App\Models\User;
use App\Services\Billing\MeteredPhotoAnalyses;
use App\Services\Billing\SnapFunnel;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Subscription;
use LogicException;
use Stripe\Subscription as StripeSubscription;

final readonly class ClaimPlanPurchase
{
    public function __construct(
        private ManagesGuestCheckout $checkout,
        private SyncStripeSubscription $syncSubscription,
        private SnapFunnel $funnel,
        private MeteredPhotoAnalyses $analyses,
    ) {}

    public function handle(PlanPurchase $purchase, User $user, string $method): PlanPurchaseClaim
    {
        if ($purchase->isClaimed()) {
            return $purchase->user_id === $user->id ? PlanPurchaseClaim::Claimed : PlanPurchaseClaim::ClaimedElsewhere;
        }

        if ($purchase->isCancelled()) {
            return PlanPurchaseClaim::Cancelled;
        }

        $user->refresh();
        if ($purchase->isScanPack()) {
            return $this->claimScanPack($purchase, $user, $method);
        }

        $customerId = $purchase->stripe_customer_id;
        $subscriptionId = $purchase->stripe_subscription_id;

        throw_unless($purchase->isPaid() && $customerId !== null && $subscriptionId !== null, LogicException::class, 'Only paid purchases can be claimed.');

        $conflict = $this->conflict($user, $customerId, $subscriptionId);

        if ($conflict instanceof PlanPurchaseClaim) {
            $purchase->update(['claim_conflict' => $conflict->value]);

            return $conflict;
        }

        $stripeSubscription = $this->checkout->subscription($subscriptionId);

        $outcome = DB::transaction(function () use ($purchase, $user, $method, $customerId, $subscriptionId, $stripeSubscription): ?PlanPurchaseClaim {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            $lockedPurchase = PlanPurchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if ($lockedPurchase->isClaimed()) {
                return $lockedPurchase->user_id === $account->id ? PlanPurchaseClaim::Claimed : PlanPurchaseClaim::ClaimedElsewhere;
            }

            if ($lockedPurchase->isCancelled()) {
                return PlanPurchaseClaim::Cancelled;
            }

            if (in_array($stripeSubscription->status, [StripeSubscription::STATUS_CANCELED, StripeSubscription::STATUS_INCOMPLETE_EXPIRED], true)) {
                $lockedPurchase->update(['cancelled_at' => now()]);

                return PlanPurchaseClaim::Cancelled;
            }

            $conflict = $this->conflict($account, $customerId, $subscriptionId);

            if ($conflict instanceof PlanPurchaseClaim) {
                $lockedPurchase->update(['claim_conflict' => $conflict->value]);

                return $conflict;
            }

            $lockedPurchase->update([
                'user_id' => $account->id,
                'claimed_at' => now(),
                'claim_method' => $method,
                'claim_conflict' => null,
            ]);

            $account->forceFill(['stripe_id' => $customerId])->save();
            $this->syncSubscription->handle($account, $stripeSubscription);

            return null;
        });

        if ($outcome instanceof PlanPurchaseClaim) {
            return $outcome;
        }

        $user->refresh();
        $this->funnel->recordClaim($purchase, $user, $method);

        return PlanPurchaseClaim::Claimed;
    }

    private function claimScanPack(PlanPurchase $purchase, User $user, string $method): PlanPurchaseClaim
    {
        $claimed = DB::transaction(function () use ($purchase, $user, $method): bool {
            $updated = PlanPurchase::query()->scanPacks()->whereKey($purchase->id)->whereNotNull('paid_at')
                ->whereNotNull('stripe_payment_intent_id')->whereNull('claimed_at')->whereNull('cancelled_at')
                ->update(['user_id' => $user->id, 'claimed_at' => now(), 'claim_method' => $method]);

            if ($updated === 1 && $purchase->scan_trial_id !== null) {
                $purchase->update(['scan_trial_id' => $this->analyses->attachTrial($user, $purchase->scan_trial_id)]);
            }

            return $updated === 1;
        }, 3);

        if ($claimed) {
            $this->funnel->recordClaim($purchase, $user, $method);

            return PlanPurchaseClaim::Claimed;
        }

        $purchase->refresh();

        return match (true) {
            $purchase->isCancelled() => PlanPurchaseClaim::Cancelled,
            ! $purchase->isClaimed() => throw new LogicException('Only paid purchases can be claimed.'),
            $purchase->user_id === $user->id => PlanPurchaseClaim::Claimed,
            default => PlanPurchaseClaim::ClaimedElsewhere,
        };
    }

    private function conflict(User $user, string $customerId, string $subscriptionId): ?PlanPurchaseClaim
    {
        $hasOtherActivePlan = Subscription::query()->whereBelongsTo($user, 'owner')->where('stripe_id', '!=', $subscriptionId)->get()
            ->contains(fn (Subscription $subscription): bool => $subscription->valid());

        if ($hasOtherActivePlan) {
            return PlanPurchaseClaim::ActivePlan;
        }

        return $user->stripe_id !== null && $user->stripe_id !== $customerId ? PlanPurchaseClaim::OtherCustomer : null;
    }
}
