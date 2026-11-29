<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Concerns\HasUsageUser;
use App\Ai\Concerns\ReasonsWithMediumEffort;
use App\Ai\SystemPrompt;
use App\Contracts\Ai\AcceptsImages;
use App\Contracts\Ai\BillsUsageToUser;
use App\Data\Billing\PhotoModel;
use App\Data\FoodAnalysisData;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ObjectType;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\Promptable;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Spatie\LaravelData\Exceptions\CannotCreateData;

#[MaxTokens(35000)]
#[Timeout(30)]
final class FoodPhotoAnalyzerAgent implements AcceptsImages, Agent, BillsUsageToUser, HasProviderOptions, HasStructuredOutput
{
    use HasUsageUser;
    use Promptable;
    use ReasonsWithMediumEffort;

    public const string PROMPT_VERSION = '12';

    public ?User $user = null;

    private ?PhotoModel $photoModel = null;

    private ?string $language = null;

    private ?string $languageCode = null;

    private ?string $region = null;

    public static function pinnedModel(): string
    {
        return PhotoModel::standard()->model;
    }

    public static function version(?string $model = null): string
    {
        return sprintf('%s/p%s', $model ?? self::pinnedModel(), self::PROMPT_VERSION);
    }

    public function usingModel(PhotoModel $model, ?User $user = null): self
    {
        $agent = $this->forModelUser($user);
        $agent->photoModel = $model;
        $agent->user = $user;

        return $agent;
    }

    public function maxTokens(): int
    {
        return $this->photoModel->maxTokens ?? 35000;
    }

    public function withLanguage(string $language, string $languageCode): self
    {
        $this->language = $language;
        $this->languageCode = $languageCode;

        return $this;
    }

    public function withRegion(string $countryCode): self
    {
        $this->region = $countryCode;

        return $this;
    }

    public function instructions(): string
    {
        $output = [
            'Give each item a display `name` and a short canonical English `match_name` (e.g., "rice, white, cooked").',
            'For food in countable units, set `count` to the number of units pictured and `count_unit` to a short singular English noun for one unit (e.g., "bar", "bun", "slice"). '
                .'Set `count_kind` to "whole" when each unit is a complete item, "part" when it is a slice, wedge or broken piece of a larger item, or "package" when it is an entire retail package with its contents. '
                .'Count a cut item with all of its parts pictured as one whole item, and give a clearly visible fraction of one complete item as a decimal count of whole items (0.5 for half a bun). Count only what is visible. '
                .'Otherwise use null for `count` and `count_unit` and "unknown" for `count_kind`.',
            "Round each item's nutrient values to one decimal place, then sum the rounded item values for each matching `total_*` field.",
            'Give one whole-number `confidence` score from 0 to 100 for the meal estimate. Lower it when the image is unclear, foods are ambiguous, or portion sizes are hard to judge.',
            'If no food is recognizable, return an empty `items` array, 0 for every total, and 0 for `confidence`.',
        ];

        if ($this->language !== null && $this->languageCode !== null) {
            $output[] = sprintf(
                'Return all `name` and `portion` values in %s (language code: `%s`). Numeric fields and structured field names stay as-is. Use natural, idiomatic terms in %s — do not transliterate from English.',
                $this->language,
                $this->languageCode,
                $this->language,
            );
        }

        return (string) new SystemPrompt(
            background: [
                'Identify every distinct food visible in the photo and estimate the nutrients in each pictured portion.',
                'You are a nutritionist specializing in food recognition. Take particular care with portions because users track per-item carbohydrate values closely.',
            ],
            context: $this->region === null ? [] : [
                sprintf(
                    'Likely country (ISO 3166-1): `%s`. Use this only to break a tie between visually plausible dishes. Never infer an extra food or override visible evidence from location alone.',
                    $this->region,
                ),
            ],
            steps: [
                '1. List foods and sides that can be portioned separately. Keep a mixed dish as one item when its ingredients cannot be distinguished and portioned separately.',
                '2. When two plausible foods differ substantially in carbohydrate content, check the cut surface, texture and shape. If they remain hard to distinguish, use a name supported by what is visible and lower confidence.',
                '3. Estimate the edible amount shown, not a standard serving size. Use the piece count, thickness and size relative to nearby foods, the plate or utensils. '
                    .'For food in a bowl or container, estimate its volume as the inner capacity (mL) times the fraction of that capacity occupied by the item. '
                    .'On a flat plate, estimate the volume of each item from the area it actually covers (cm²) times its average thickness (cm). '
                    .'Convert either volume to grams using a plausible bulk density for the food as served (g/mL). If the image gives little evidence of scale or depth, rely on visible size or count cues and lower confidence. '
                    .'Check that the estimated portions fit the amount visible on the plate. Describe each portion in `portion` (e.g., "2 slices") and give its total weight as a number in `grams`.',
                '4. Include likely cooking oil or butter in the prepared item when its appearance supports it. Count a visible sauce or dressing once. If listed separately, exclude it from the food it covers.',
                '5. For each item, use a typical nutrient composition per 100 g for the food as served and scale it to the estimated edible grams. For a mixed dish, estimate how much of it is starch from what is visible; a little rice or bread accounts for only part of the dish. Return `calories` in kcal and `protein`, `carbs`, `fat`, and `fiber` in grams. Include dietary fiber in `carbs`.',
            ],
            output: $output,
        );
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        $foodItemSchema = new ObjectType([
            'name' => $schema->string()->required(),
            'calories' => $schema->number()->required(),
            'protein' => $schema->number()->required(),
            'carbs' => $schema->number()->required(),
            'fat' => $schema->number()->required(),
            'fiber' => $schema->number()->required(),
            'portion' => $schema->string()->required(),
            'grams' => $schema->number()->required(),
            'match_name' => $schema->string()->required(),
            'count' => $schema->number()->nullable()->required(),
            'count_unit' => $schema->string()->nullable()->required(),
            'count_kind' => $schema->string()->enum(['whole', 'part', 'package', 'unknown'])->required(),
        ])->withoutAdditionalProperties();

        return [
            'items' => $schema->array()->items($foodItemSchema)->required(),
            'total_calories' => $schema->number()->required(),
            'total_protein' => $schema->number()->required(),
            'total_carbs' => $schema->number()->required(),
            'total_fat' => $schema->number()->required(),
            'total_fiber' => $schema->number()->required(),
            'confidence' => $schema->number()->required(),
        ];
    }

    public function analyze(string $imageBase64, string $mimeType): FoodAnalysisData
    {
        $model = $this->photoModel ?? PhotoModel::standard();
        $response = $this->promptPhoto($imageBase64, $mimeType, $model->providers());

        try {
            return $this->toAnalysisData($response, $model);
        } catch (CannotCreateData $cannotCreateData) {
            Log::warning('food_photo_output_retried', [
                'provider' => $response->meta->provider,
                'model' => $response->meta->model,
                'reason' => $cannotCreateData->getMessage(),
            ]);

            $retryResponse = $this->promptPhoto($imageBase64, $mimeType, [
                $response->meta->provider ?? $model->provider => $response->meta->model,
            ]);

            return $this->toAnalysisData($retryResponse, $model);
        }
    }

    /**
     * @param  array<string, string|null>  $providers
     */
    private function promptPhoto(string $imageBase64, string $mimeType, array $providers): StructuredAgentResponse
    {
        return $this->prompt(
            'Analyze this food photo and provide nutritional breakdown for all food items visible.',
            attachments: [
                new Base64Image($imageBase64, $mimeType),
            ],
            provider: $providers,
        );
    }

    private function toAnalysisData(StructuredAgentResponse $response, PhotoModel $model): FoodAnalysisData
    {
        /** @var array<string, mixed> $data */
        $data = $response->toArray();
        $data['analyzer_version'] = self::version($response->meta->model ?? $model->model);

        return FoodAnalysisData::from($data);
    }
}
