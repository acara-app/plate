<?php

declare(strict_types=1);

namespace App\Services\Billing;

final readonly class StripeBilling
{
    public static function liveMode(): bool
    {
        return str_starts_with(config()->string('cashier.key'), 'pk_live_');
    }

    public function isConfigured(): bool
    {
        return filled(config('cashier.key')) && filled(config('cashier.secret')) && filled(config('cashier.webhook.secret'));
    }
}
