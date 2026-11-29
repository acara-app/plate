<?php

declare(strict_types=1);

namespace App\Data;

use Laravel\Ai\Files\Base64Image;

final class ChatPhotoAttachment extends Base64Image
{
    public const string MEAL = 'meal_photo';

    public const string LABEL = 'nutrition_label';

    public function __construct(string $base64, ?string $mimeType, public readonly string $role)
    {
        parent::__construct($base64, $mimeType);
    }

    public static function make(string $base64, ?string $mimeType, ?string $role): Base64Image
    {
        return $role === null ? new Base64Image($base64, $mimeType) : new self($base64, $mimeType, $role);
    }

    public static function isLabel(Base64Image $image): bool
    {
        return $image instanceof self && $image->role === self::LABEL;
    }

    /**
     * @param  array<int, Base64Image>  $images
     * @return list<Base64Image>
     */
    public static function withoutLabels(array $images): array
    {
        return array_values(array_filter($images, fn (Base64Image $image): bool => ! self::isLabel($image)));
    }
}
