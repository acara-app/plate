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
        if (! is_numeric($payload['total_calories'] ?? null) || ! is_finite((float) $payload['total_calories'])) {
            $payload['total_calories'] = 0.0;
        }

        return FoodAnalysisData::from($payload);
    }

    public function analysis(): ?FoodAnalysisData
    {
        if (! $this->draft instanceof AnalysisDraft) {
            return null;
        }

        return FoodAnalysisData::from($this->draft->payload);
    }
}
