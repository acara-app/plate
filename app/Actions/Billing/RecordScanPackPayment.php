<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Enums\PlanPurchaseClaim;
use App\Jobs\SendPlanPurchaseClaimLink;
use App\Models\PlanPurchase;
use App\Models\User;
use App\Services\Billing\SnapFunnel;
use App\Services\Billing\StripeBilling;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final readonly class RecordScanPackPayment
{
    public function __construct(private SnapFunnel $funnel, private ClaimPlanPurchase $claimPurchase) {}

    /** @param array<array-key, mixed> $object */
    public function handle(string $type, array $object, bool $live): void
    {
        $id = data_get($object, 'metadata.scan_pack');
        $intent = $object['payment_intent'] ?? null;

        if (! is_string($id) || ! Str::isUlid($id) || $live !== StripeBilling::liveMode()) {
            return;
        }

        $purchase = PlanPurchase::query()->scanPacks()->whereKey($id);

        if ($type === 'charge.refunded') {
            if (! is_string($intent) || ($object['amount_refunded'] ?? 0) <= 0) {
                return;
            }

            $purchase->where(fn (Builder $query): Builder => $query->whereNull('stripe_payment_intent_id')
                ->orWhere('stripe_payment_intent_id', $intent));
            if (($object['refunded'] ?? false) === true) {
                (clone $purchase)->whereNull('cancelled_at')->update(['cancelled_at' => now()]);
            }
            $purchase->whereNull('refunded_at')->update(['refunded_at' => now()]);

            return;
        }

        $session = $object['id'] ?? null;
        if (! is_string($session) || ($object['mode'] ?? null) !== 'payment' || ($object['client_reference_id'] ?? null) !== $id) {
            return;
        }

        $purchase->where('stripe_checkout_session_id', $session)->whereNull('paid_at');

        if (in_array($type, ['checkout.session.async_payment_failed', 'checkout.session.expired'], true)) {
            $purchase->update(['cancelled_at' => now()]);

            return;
        }

        $email = data_get($object, 'customer_details.email');
        $price = data_get($object, 'metadata.price_id');
        if (($object['payment_status'] ?? null) !== 'paid' || ($object['currency'] ?? null) !== 'usd'
            || ($object['amount_subtotal'] ?? null) !== PlanPurchase::SCAN_PACK_CENTS
            || ($object['amount_total'] ?? 0) < PlanPurchase::SCAN_PACK_CENTS
            || ! is_string($price) || ! is_string($intent) || ! is_string($email) || blank($email)) {
            return;
        }

        $recorded = $purchase->where('stripe_price_id', $price)
            ->where(fn (Builder $query): Builder => $query->whereNull('cancelled_at')->orWhereNotNull('refunded_at'))
            ->update([
                'stripe_payment_intent_id' => $intent,
                'email' => Str::lower(mb_trim($email)),
                'paid_at' => now(),
            ]);

        if ($recorded === 1) {
            $paid = PlanPurchase::query()->findOrFail($id);
            $this->funnel->recordScanPackPayment($paid);
            if (! $paid->isCancelled() && ! $this->activateForBuyer($paid)) {
                dispatch(new SendPlanPurchaseClaimLink($id))->afterCommit();
            }
        }
    }

    private function activateForBuyer(PlanPurchase $purchase): bool
    {
        $buyer = $purchase->user;

        if (! $buyer instanceof User || $purchase->buyerEmail() !== $purchase->email) {
            return false;
        }

        return rescue(fn (): bool => $this->claimPurchase->handle($purchase, $buyer, 'signed_in') === PlanPurchaseClaim::Claimed, false);
    }
}
