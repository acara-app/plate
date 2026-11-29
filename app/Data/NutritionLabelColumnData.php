<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapInputName(SnakeCaseMapper::class)]
final class NutritionLabelColumnData extends Data
{
    /**
     * @param  list<string>  $sharedFlavors
     * @param  list<string>  $flavorAliases
     * @param  list<string>  $innerUnitAliases
     * @param  array<string, float|int|null>  $nutrients
     */
    public function __construct(
        public ?string $flavor,
        public array $flavorAliases,
        public string $basisText,
        public string $basisKind,
        public ?float $basisGrams,
        public ?float $basisPieces,
        public ?int $packagePieces,
        public ?string $packageCountText,
        public array $innerUnitAliases,
        public array $nutrients,
        public array $sharedFlavors = [],
    ) {}

    public function hasSupportedBasis(): bool
    {
        return mb_trim($this->basisText) !== '' && ! in_array($this->basisKind, ['unknown', 'volume'], true);
    }
}
