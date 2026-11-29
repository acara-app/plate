<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
final class NutritionLabelData extends Data
{
    /**
     * @param  list<string>  $productAliases
     * @param  list<NutritionLabelColumnData>  $columns
     */
    public function __construct(
        public array $productAliases,
        public array $columns,
    ) {}
}
