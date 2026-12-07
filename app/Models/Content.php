<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\ContentMetaData;
use App\Enums\ContentType;
use App\Enums\FoodCategory;
use App\Enums\PostCategory;
use BackedEnum;
use Carbon\CarbonInterface;
use Database\Factories\ContentFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property-read int $id
 * @property-read ContentType $type
 * @property-read string $slug
 * @property-read string $title
 * @property-read array<string, mixed> $body
 * @property-read array{
 *     seo_title?: string,
 *     seo_description?: string,
 *     manual_links?: array<int, array{slug: string, anchor: string}>
 * }|null $meta_data
 * @property-read FoodCategory|PostCategory|null $category
 * @property-read string|null $image_path
 * @property-read string|null $image_url
 * @property-read ContentMetaData|null $meta
 * @property-read string $meta_title
 * @property-read string $meta_description
 * @property-read bool $is_published
 * @property-read string $locale
 * @property-read string|null $translation_group
 * @property-read string $display_name
 * @property-read string|null $diabetic_insight
 * @property-read array<string, float|int|null> $nutrition
 * @property-read string|null $glycemic_assessment
 * @property-read int $glycemic_index
 * @property-read string $glycemic_load
 * @property-read float $glycemic_load_numeric
 * @property-read string $category_label
 * @property-read array<int, array{slug: string, anchor: string}> $manual_links
 * @property-read CarbonInterface $created_at
 * @property-read CarbonInterface $updated_at
 */
#[Unguarded]
final class Content extends Model
{
    /** @use HasFactory<ContentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'id' => 'integer',
            'type' => ContentType::class,
            'slug' => 'string',
            'title' => 'string',
            'body' => 'array',
            'meta_data' => 'array',
            'image_path' => 'string',
            'is_published' => 'boolean',
            'locale' => 'string',
            'translation_group' => 'string',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Content, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(self::class, 'translation_group', 'translation_group');
    }

    /** @return Attribute<FoodCategory|PostCategory|null, FoodCategory|PostCategory|string|null> */
    protected function category(): Attribute
    {
        return Attribute::make(get: fn (mixed $value): FoodCategory|PostCategory|null => match ($this->type) {
            ContentType::Food => is_string($value) ? FoodCategory::tryFrom($value) : null,
            ContentType::Post => is_string($value) ? PostCategory::tryFrom($value) : null,
            default => null,
        }, set: fn (FoodCategory|PostCategory|string|null $value): array => ['category' => $value instanceof BackedEnum ? $value->value : $value])->withoutObjectCaching();
    }

    /**
     * @param  Builder<Content>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * @param  Builder<Content>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, ContentType $type): void
    {
        $query->where('type', $type);
    }

    /**
     * @param  Builder<Content>  $query
     */
    #[Scope]
    protected function food(Builder $query): void
    {
        $query->ofType(ContentType::Food);
    }

    /**
     * @param  Builder<Content>  $query
     */
    #[Scope]
    protected function inCategory(Builder $query, FoodCategory|PostCategory $category): void
    {
        $query->where('category', $category);
    }

    /**
     * @param  Builder<Content>  $query
     */
    #[Scope]
    protected function post(Builder $query): void
    {
        $query->ofType(ContentType::Post);
    }

    /**
     * @param  Builder<Content>  $query
     */
    #[Scope]
    protected function inLocale(Builder $query, string $locale): void
    {
        $query->where('locale', $locale);
    }

    /** @return Attribute<string|null, never> */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->image_path) {
                return null;
            }
            if (str_starts_with($this->image_path, 'https://')) {
                return $this->image_path;
            }

            return Storage::disk('s3_public')->url($this->image_path);
        });
    }

    /** @return Attribute<ContentMetaData|null, never> */
    protected function meta(): Attribute
    {
        return Attribute::get(function (): ?ContentMetaData {
            $data = $this->meta_data;
            if ($data === null) {
                return null;
            }

            return new ContentMetaData(
                seoTitle: $data['seo_title'] ?? '',
                seoDescription: $data['seo_description'] ?? '',
                manualLinks: $data['manual_links'] ?? [],
            );
        })->withoutObjectCaching();
    }

    /** @return Attribute<string, never> */
    protected function metaTitle(): Attribute
    {
        return Attribute::get(function (): string {
            $meta = $this->meta;
            if ($meta === null) {
                return '';
            }

            return $meta->seoTitle;
        });
    }

    /** @return Attribute<string, never> */
    protected function metaDescription(): Attribute
    {
        return Attribute::get(function (): string {
            $meta = $this->meta;
            if ($meta === null) {
                return '';
            }

            return $meta->seoDescription;
        });
    }

    /** @return Attribute<string, never> */
    protected function displayName(): Attribute
    {
        return Attribute::get(function (): string {
            /** @var string $displayName */
            $displayName = $this->body['display_name'] ?? $this->title;

            return $displayName;
        });
    }

    /** @return Attribute<string|null, never> */
    protected function diabeticInsight(): Attribute
    {
        return Attribute::get(function (): ?string {
            /** @var string|null $insight */
            $insight = $this->body['diabetic_insight'] ?? null;

            return $insight;
        });
    }

    /** @return Attribute<array<string, float|int|null>, never> */
    protected function nutrition(): Attribute
    {
        return Attribute::get(function (): array {
            /** @var array<string, float|int|null> $nutrition */
            $nutrition = $this->body['nutrition'] ?? [];

            return $nutrition;
        });
    }

    /** @return Attribute<string|null, never> */
    protected function glycemicAssessment(): Attribute
    {
        return Attribute::get(function (): ?string {
            /** @var string|null $assessment */
            $assessment = $this->body['glycemic_assessment'] ?? null;

            return $assessment;
        });
    }

    /** @return Attribute<int, never> */
    protected function glycemicIndex(): Attribute
    {
        return Attribute::get(function (): int {
            /** @var int|null $storedGi */
            $storedGi = $this->body['glycemic_index'] ?? null;
            if ($storedGi !== null) {
                return $storedGi;
            }
            $category = $this->category;
            if ($category instanceof FoodCategory) {
                return $category->averageGlycemicIndex();
            }

            return 50;
        });
    }

    /** @return Attribute<string, never> */
    protected function glycemicLoad(): Attribute
    {
        return Attribute::get(function (): string {
            /** @var string|null $load */
            $load = $this->body['glycemic_load'] ?? null;
            if ($load !== null) {
                return $load;
            }
            $numericGl = $this->glycemic_load_numeric;

            return match (true) {
                $numericGl <= 10 => 'low',
                $numericGl <= 19 => 'medium',
                default => 'high',
            };
        });
    }

    /** @return Attribute<float, never> */
    protected function glycemicLoadNumeric(): Attribute
    {
        return Attribute::get(function (): float {
            /** @var float|null $storedGl */
            $storedGl = $this->body['glycemic_load_numeric'] ?? null;
            if ($storedGl !== null) {
                return $storedGl;
            }
            $nutrition = $this->nutrition;
            $carbs = (float) ($nutrition['carbs'] ?? 0);
            $fiber = (float) ($nutrition['fiber'] ?? 0);
            $netCarbs = max(0, $carbs - $fiber);
            $gi = $this->glycemic_index;

            return round(($gi * $netCarbs) / 100, 1);
        });
    }

    /** @return Attribute<string, never> */
    protected function categoryLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->category?->label() ?? 'Uncategorized');
    }

    /** @return Attribute<array<int, array{slug: string, anchor: string}>, never> */
    protected function manualLinks(): Attribute
    {
        return Attribute::get(function (): array {
            $metaData = $this->meta_data;
            if ($metaData === null) {
                return [];
            }
            /** @var array<int, array{slug: string, anchor: string}> $links */
            $links = $metaData['manual_links'] ?? [];

            return $links;
        });
    }
}
