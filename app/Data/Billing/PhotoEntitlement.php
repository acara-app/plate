<?php

declare(strict_types=1);

namespace App\Data\Billing;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

final class PhotoEntitlement extends Data
{
    #[Computed]
    public ?int $remaining;

    #[Computed]
    public bool $exhausted;

    public function __construct(
        public bool $enabled = false,
        public ?int $limit = null,
        public int $used = 0,
        public ?string $resetsAt = null,
        public string $mode = 'standard',
        public bool $canUpgrade = false,
        public ?PhotoOffer $offer = null,
        public ?string $variant = null,
        #[Hidden] public ?int $trialId = null,
        #[Hidden] public ?int $trialUsed = null,
    ) {
        $this->remaining = $this->limit === null ? null : max(0, $this->limit - $this->used);
        $this->exhausted = $this->limit !== null && $this->used >= $this->limit;
    }

    public function offersScanPack(bool $fromPricing = false): bool
    {
        return $this->enabled && match ($this->mode) {
            'trial' => $fromPricing || $this->used > 0,
            'pack' => $this->exhausted,
            default => false,
        };
    }

    public function remaining(): ?int
    {
        return $this->remaining;
    }

    public function exhausted(): bool
    {
        return $this->exhausted;
    }

    /** @return array{source: string, placement: string, variant: string, free_scans_used?: int} */
    public function publicOfferProperties(string $placement): array
    {
        $properties = [
            'source' => 'public_snap_to_track',
            'placement' => $placement,
            'variant' => $this->variant ?? 'baseline',
        ];

        $freeScansUsed = $this->freeScansUsed();
        if ($freeScansUsed !== null) {
            $properties['free_scans_used'] = $freeScansUsed;
        }

        return $properties;
    }

    public function freeScansUsed(): ?int
    {
        return $this->mode === 'trial' ? $this->used : $this->trialUsed;
    }
}
