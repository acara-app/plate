<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\HealthEntryType;
use App\Enums\MealType;
use App\Models\AnalysisDraft;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

final class ReviewedMealData extends Data
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public array $items,
        public CarbonImmutable $measuredAt,
        public ?string $notes = null,
        public ?MealType $mealType = null,
        public ?string $mealName = null,
        public bool $mealNameProvided = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            items: self::normalizeItems($data['items'] ?? null),
            measuredAt: Date::parse(is_string($data['measured_at'] ?? null) ? $data['measured_at'] : 'now')->toImmutable(),
            notes: is_string($data['notes'] ?? null) && mb_trim($data['notes']) !== '' ? $data['notes'] : null,
            mealType: MealType::tryFrom(is_string($data['meal_type'] ?? null) ? $data['meal_type'] : ''),
            mealName: is_string($data['meal_name'] ?? null) && mb_trim($data['meal_name']) !== '' ? mb_trim($data['meal_name']) : null,
            mealNameProvided: array_key_exists('meal_name', $data),
        );
    }

    public static function gramsFromPortion(?string $portion): ?float
    {
        if ($portion === null || preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*(?:g|grams?)(?![a-z])/i', $portion, $matches) !== 1) {
            return null;
        }

        return round((float) str_replace(',', '.', $matches[1]), 1);
    }

    /** @return list<array<string, mixed>> */
    public static function normalizeItems(mixed $values): array
    {
        $items = [];

        foreach (is_array($values) ? $values : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $normalized = [];

            foreach ($item as $key => $value) {
                $normalized[(string) $key] = $value;
            }

            $items[] = $normalized;
        }

        return $items;
    }

    public function toHealthLogData(AnalysisDraft $draft): HealthLogData
    {
        return $this->toHealthLogDataWithMetadata([
            'confidence' => $draft->payload['confidence'] ?? null,
            'analyzer_version' => $draft->payload['analyzer_version'] ?? null,
            'source' => $draft->source->value,
            'draft_reference' => mb_substr($draft->token_hash, 0, 12),
            'nutrition_label' => $draft->payload['nutrition_label'] ?? null,
            'items' => $draft->payload['items'] ?? [],
        ]);
    }

    /** @param array<array-key, mixed> $metadata */
    public function toHealthLogDataWithMetadata(array $metadata): HealthLogData
    {
        return new HealthLogData(
            isHealthData: true,
            logType: HealthEntryType::Food,
            carbsGrams: $this->totalOf('carbs'),
            proteinGrams: $this->totalOf('protein'),
            fatGrams: $this->totalOf('fat'),
            calories: (int) round($this->totalOf('calories')),
            measuredAt: $this->measuredAt,
            notes: $this->mealLabel(),
            foodItems: $this->normalizedItems(self::normalizeItems($metadata['items'] ?? null)),
            confidence: is_int($metadata['confidence'] ?? null) ? $metadata['confidence'] : null,
            analyzerVersion: is_string($metadata['analyzer_version'] ?? null) ? $metadata['analyzer_version'] : null,
            foodSource: is_string($metadata['source'] ?? null) ? $metadata['source'] : null,
            draftReference: is_string($metadata['draft_reference'] ?? null) ? $metadata['draft_reference'] : null,
            mealType: $this->mealType,
            fiberGrams: $this->hasAny('fiber') ? $this->totalOf('fiber') : null,
            mealName: $this->mealName,
            mealNameProvided: $this->mealNameProvided,
            nutritionLabel: is_array($metadata['nutrition_label'] ?? null) ? $metadata['nutrition_label'] : null,
        );
    }

    public function totalOf(string $field): float
    {
        $total = 0.0;

        foreach ($this->items as $item) {
            $total += is_numeric($item[$field] ?? null) ? (float) $item[$field] : 0.0;
        }

        return round($total, 1);
    }

    private function hasAny(string $field): bool
    {
        return array_any($this->items, fn (array $item): bool => is_numeric($item[$field] ?? null));
    }

    /**
     * @param  list<array<string, mixed>>  $storedItems
     * @return list<array<string, mixed>>
     */
    private function normalizedItems(array $storedItems): array
    {
        $normalized = array_map(fn (array $item): array => [
            'name' => is_string($item['name'] ?? null) ? $item['name'] : '',
            'portion' => is_string($item['portion'] ?? null) ? $item['portion'] : null,
            'grams' => is_numeric($item['grams'] ?? null) ? round((float) $item['grams'], 1) : null,
            'calories' => is_numeric($item['calories'] ?? null) ? round((float) $item['calories'], 1) : 0.0,
            'protein' => is_numeric($item['protein'] ?? null) ? round((float) $item['protein'], 1) : 0.0,
            'carbs' => is_numeric($item['carbs'] ?? null) ? round((float) $item['carbs'], 1) : 0.0,
            'fat' => is_numeric($item['fat'] ?? null) ? round((float) $item['fat'], 1) : 0.0,
            'fiber' => is_numeric($item['fiber'] ?? null) ? round((float) $item['fiber'], 1) : null,
            'provenance' => in_array($item['provenance'] ?? null, ['model', 'reference'], true) ? 'model' : 'user',
        ], $this->items);

        if (! array_any($storedItems, fn (array $stored): bool => isset($stored['label_nutrients']))) {
            return $normalized;
        }

        foreach ($normalized as $index => $item) {
            $samePortion = fn (array $candidate): bool => ($candidate['name'] ?? null) === $item['name']
                && ($candidate['portion'] ?? null) === $item['portion']
                && (is_numeric($candidate['grams'] ?? null) ? round((float) $candidate['grams'], 1) : null) === $item['grams'];
            $matches = array_filter($storedItems, $samePortion);
            if (count($matches) !== 1) {
                continue;
            }

            if (count(array_filter($normalized, $samePortion)) !== 1) {
                continue;
            }

            $stored = reset($matches);
            $storedFields = $stored['label_nutrients'] ?? null;
            if (! is_array($storedFields)) {
                continue;
            }

            $verified = array_filter(['calories', 'carbs', 'protein', 'fat', 'fiber'], fn (string $field): bool => in_array($field, $storedFields, true)
                && is_numeric($stored[$field] ?? null)
                && is_numeric($this->items[$index][$field] ?? null)
                && (float) $stored[$field] === (float) $item[$field]);
            if ($verified !== []) {
                $normalized[$index]['label_nutrients'] = array_values($verified);
            }
        }

        return $normalized;
    }

    private function mealLabel(): string
    {
        if ($this->notes !== null) {
            return $this->notes;
        }

        $names = array_filter(array_map(
            fn (array $item): string => is_string($item['name'] ?? null) ? mb_trim($item['name']) : '',
            $this->items,
        ), fn (string $name): bool => $name !== '');

        return Str::limit(implode(', ', $names), 500, '');
    }
}
