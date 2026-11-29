<?php

declare(strict_types=1);

namespace App\Actions;

use App\Ai\Agents\FoodPhotoAnalyzerAgent;
use App\Ai\Agents\NutritionLabelReaderAgent;
use App\Contracts\Billing\ManagesPhotoAnalyses;
use App\Data\Billing\PhotoAnalysisContext;
use App\Data\Billing\PhotoModel;
use App\Data\FoodAnalysisData;
use App\Models\User;
use App\Utilities\Base64Image;
use App\Utilities\CountryUtil;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class AnalyzeFoodPhotoAction
{
    private const int MODEL_MAX_SIDE = 1024;

    private const int LABEL_DEADLINE_SECONDS = 45;

    public function __construct(
        private FoodPhotoAnalyzerAgent $agent,
        private ResizePhoto $resizePhoto,
        private NutritionLabelReaderAgent $labelReader,
        private MatchNutritionLabel $matchNutritionLabel,
    ) {}

    public function handle(string $imageBase64, string $mimeType, ?string $language = null, ?string $languageCode = null, ?PhotoAnalysisContext $context = null, ?Base64Image $labelPhoto = null): FoodAnalysisData
    {
        $context ??= PhotoAnalysisContext::fromRequest(request(), 'photo_tool', $imageBase64);

        if ($labelPhoto instanceof Base64Image) {
            $context = $context->withLabel($labelPhoto);
        }

        return resolve(ManagesPhotoAnalyses::class)->analyze(
            $context,
            fn (PhotoModel $model): FoodAnalysisData => $this->analyzeUsingModel($imageBase64, $mimeType, $model, $language, $languageCode, $context->user, $context->requestId, $context->region, $labelPhoto),
        );
    }

    public function analyzeUsingModel(string $imageBase64, string $mimeType, PhotoModel $model, ?string $language = null, ?string $languageCode = null, ?User $user = null, ?string $requestId = null, ?string $region = null, ?Base64Image $labelPhoto = null): FoodAnalysisData
    {
        $labelDeadline = now()->addSeconds(self::LABEL_DEADLINE_SECONDS);
        $agent = $this->agent->usingModel($model, $user);

        if ($language !== null && $languageCode !== null) {
            $agent->withLanguage($language, $languageCode);
        }

        $region ??= CountryUtil::fromTimezone($user?->resolveTimezone());

        if ($region !== null) {
            $agent->withRegion($region);
        }

        $jpeg = $this->jpegForModel($imageBase64);

        if ($jpeg !== null) {
            $imageBase64 = base64_encode($jpeg);
            $mimeType = 'image/jpeg';
        }

        $startedAt = microtime(true);
        try {
            $analysis = $agent->analyze($imageBase64, $mimeType);
            if (! $labelPhoto instanceof Base64Image || $analysis->items->count() === 0) {
                return $analysis;
            }

            $labelReader = $this->labelReader->withDeadline($labelDeadline);
            if (! $labelReader->hasTimeLeft()) {
                return $analysis;
            }

            try {
                $panel = $labelReader->read($labelPhoto->base64(), $labelPhoto->mimeType, $model, $user);

                return $this->matchNutritionLabel->handle($analysis, $panel, $imageBase64, $mimeType, $labelPhoto, $model, $user, $labelDeadline);
            } catch (Throwable $exception) {
                report($exception);

                return $analysis;
            }
        } finally {
            Log::info('food_photo_provider_finished', [
                'request_id' => $requestId,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }
    }

    private function jpegForModel(string $imageBase64): ?string
    {
        $bytes = base64_decode($imageBase64, true);

        if ($bytes === false || $bytes === '') {
            return null;
        }

        return $this->resizePhoto->handle($bytes, self::MODEL_MAX_SIDE);
    }
}
