<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\AnalysisDraftStatus;
use App\Models\AnalysisDraft;

final readonly class AnalysisDraftResolutionData
{
    public function __construct(
        public AnalysisDraftStatus $status,
        public ?AnalysisDraft $draft = null,
    ) {}

    public function previewAnalysis(): ?FoodAnalysisData
    {
        if (! $this->draft instanceof AnalysisDraft) {
            return null;
        }

        $payload = $this->draft->payload;
        if (empty($payload['items'])) {
            return null;
        }

        $payload['total_calories'] = $this->previewCalories() ?? 0.0;

        return FoodAnalysisData::from($payload);
    }

    public function previewCalories(): ?float
    {
        $value = $this->draft?->payload['total_calories'] ?? null;

        return is_numeric($value) && is_finite((float) $value) && $value >= 0 ? (float) $value : null;
    }

    public function analysis(): ?FoodAnalysisData
    {
        if (! $this->draft instanceof AnalysisDraft) {
            return null;
        }

        return FoodAnalysisData::from($this->draft->payload);
    }
}
