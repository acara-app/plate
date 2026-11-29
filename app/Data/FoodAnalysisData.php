<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

#[MapInputName(SnakeCaseMapper::class)]
final class FoodAnalysisData extends Data
{
    /**
     * @param  DataCollection<int, FoodItemData>  $items
     * @param  array<string, mixed>|Optional  $nutritionLabel
     */
    public function __construct(
        #[DataCollectionOf(FoodItemData::class)]
        public DataCollection $items,
        public float $totalCalories,
        public float $totalProtein,
        public float $totalCarbs,
        public float $totalFat,
        public int $confidence,
        public ?string $analyzerVersion = null,
        public ?float $totalFiber = null,
        public array|Optional $nutritionLabel = new Optional,
    ) {}
}
