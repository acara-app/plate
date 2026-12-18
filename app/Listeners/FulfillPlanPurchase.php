<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Actions\Billing\RecordPlanPurchasePayment;
use App\Services\Billing\SnapFunnel;
use Laravel\Cashier\Events\WebhookReceived;

final readonly class FulfillPlanPurchase
{
    public function __construct(private RecordPlanPurchasePayment $recordPayment, private SnapFunnel $funnel) {}

    public function handle(WebhookReceived $event): void
    {
        /** @var array<string, mixed> $payload */
        $payload = $event->payload;
        $object = data_get($payload, 'data.object');

        if (blank(config('cashier.webhook.secret')) || ! is_array($object)) {
            return;
        }

        $objectId = $object['id'] ?? null;

        match ($payload['type'] ?? null) {
            'checkout.session.completed' => is_string($objectId) ? $this->funnel->recordCheckoutCompletion($objectId, ($payload['livemode'] ?? false) === true) : null,
            'invoice.paid', 'invoice.payment_succeeded' => $this->recordPayment->handle($object),
            'customer.subscription.deleted' => is_string($objectId) ? $this->recordPayment->cancel($objectId) : null,
            default => null,
        };
    }
}
