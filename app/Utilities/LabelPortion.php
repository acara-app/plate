<?php

declare(strict_types=1);

namespace App\Utilities;

use Illuminate\Support\Str;

final class LabelPortion
{
    private const array NUMBERS = [
        'a' => 1, 'an' => 1, 'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4,
        'five' => 5, 'six' => 6, 'half' => 0.5, 'quarter' => 0.25,
        'нэг' => 1, 'хоёр' => 2, 'гурван' => 3, 'дөрвөн' => 4, 'хагас' => 0.5,
    ];

    private const array UNIT_TRANSLATIONS = [
        'савх' => 'stick', 'хэрчим' => 'slice', 'зүсэм' => 'slice', 'савлагаа' => 'package',
        'уут' => 'bag', 'ширхэг' => 'piece', 'сэндвич' => 'sandwich', 'талх' => 'bread',
    ];

    private const array GENERIC = ['food', 'product', 'item', 'snack', 'piece', 'flavor', 'pack', 'package', 'serving'];

    /** @param list<string> $aliases */
    public static function matches(string $text, array $aliases): bool
    {
        $normalized = ' '.self::normalize($text).' ';

        foreach ($aliases as $alias) {
            $term = self::normalize($alias);
            if ($term !== '' && ! in_array($term, self::GENERIC, true) && str_contains($normalized, ' '.$term.' ')) {
                return true;
            }
        }

        return false;
    }

    public static function isInnerUnit(string $noun, string $portion): bool
    {
        if (! preg_match('/^\p{L}{1,48}$/u', $noun)
            || ! preg_match('/(?<!\p{L})'.preg_quote($noun, '/').'(?!\p{L})/iu', $portion)) {
            return false;
        }

        return ! in_array(self::normalize($noun), [
            'g', 'gr', 'gram', 'kg', 'mg', 'ml', 'l', 'oz', 'ounce', 'pound', 'lb', 'г', 'гр', 'грамм', 'кг', 'мл', 'л',
            'piece', 'serving', 'portion', 'bag', 'box', 'packet', 'pack', 'package', 'sachet', 'carton',
            'cup', 'bowl', 'handful', 'spoon', 'slice', 'half', 'quarter', 'part', 'chunk', 'wedge', 'fragment',
            'хэсэг', 'тал', 'аяга', 'халбага', 'боодол', 'хайрцаг', 'уут', 'порц', 'хагас',
        ], true);
    }

    /** @param list<string> $aliases */
    public static function count(string $portion, array $aliases, bool &$fragmentCount = false): ?float
    {
        $fragmentCount = false;
        $text = mb_strtolower(strtr($portion, ['½' => ' 1/2', '¼' => ' 1/4', '¾' => ' 3/4']));
        $allowed = array_filter(array_map(self::normalize(...), $aliases));
        $counts = [];
        foreach (preg_split('/[()]/u', $text) ?: [] as $phrase) {
            $phrase = mb_trim($phrase);
            if (preg_match('/\b(?:between|to|or|plus|and)\b|\d\s*[-–—]\s*\d/u', $phrase)) {
                return null;
            }

            if (! preg_match('/^(?:(?:about|approximately|roughly)\s+|[~≈]\s*)?(\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:\.\d+)?|[\p{L}]+)\s+(.+)$/u', $phrase, $parts)) {
                continue;
            }

            $value = self::quantity($parts[1]);
            $description = preg_split('/[,;]|\s+(?:with|weighing|filled with|topped with)\s+/u', $parts[2], 2);
            $noun = $description[0] ?? $parts[2];
            $noun = preg_replace('/^(?:of (?:a|an|one|the) |a |an )/u', '', $noun) ?? $noun;
            $noun = preg_replace('/^ширхэг\s+(?=\p{L})/u', '', $noun) ?? $noun;
            $noun = self::normalize($noun);
            if (preg_match('/\b(?:piece|slice|chunk|part|fragment|half|quarter) of\b/u', $noun)) {
                $fragmentCount = true;
            }

            if ($value === null) {
                continue;
            }

            if ($noun === '') {
                continue;
            }

            if (preg_match('/\b(?:of|per|some|partial|half|quarter)\b/u', $noun)) {
                continue;
            }

            foreach ($allowed as $alias) {
                if ($noun === $alias || str_ends_with($noun, ' '.$alias)) {
                    $prefix = mb_trim(mb_substr($noun, 0, mb_strlen($noun) - mb_strlen($alias)));
                    if ((in_array($alias, ['piece', 'item', 'unit', 'each'], true) && ! in_array($prefix, ['', 'whole', 'entire', 'бүтэн', 'бүхэл'], true))
                        || preg_match('/\b(?:slice|chunk|wedge|part|fragment|half|quarter|хэсэг|хагас)\b/u', $prefix)) {
                        $fragmentCount = true;

                        continue;
                    }

                    if (! preg_match('/\b(?:bag|box|packet|pack|package|cup|piece|gram|g|ml)\b/u', $prefix)) {
                        $counts[] = $value;
                    }
                }
            }
        }

        $counts = array_unique($counts);

        return count($counts) === 1 ? reset($counts) : null;
    }

    private static function quantity(string $text): ?float
    {
        if (isset(self::NUMBERS[$text])) {
            return (float) self::NUMBERS[$text];
        }

        if (is_numeric($text)) {
            return (float) $text > 0 ? (float) $text : null;
        }

        if (preg_match('/^(?:(\d+)\s+)?(\d+)\/(\d+)$/', $text, $parts) && (int) $parts[3] > 0) {
            return (float) ($parts[1] ?: 0) + ((int) $parts[2] / (int) $parts[3]);
        }

        return null;
    }

    private static function normalize(string $text): string
    {
        $text = preg_replace('/[^\p{L}\d]+/u', ' ', mb_strtolower($text)) ?? '';

        return implode(' ', array_map(
            fn (string $word): string => self::UNIT_TRANSLATIONS[$word] ?? (preg_match('/^[a-z]{3,}$/', $word) ? Str::singular($word) : $word),
            explode(' ', mb_trim($text)),
        ));
    }
}
