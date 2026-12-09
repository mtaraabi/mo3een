<?php

namespace App\Support;

/**
 * Reads "@handle" mentions and compares handles loosely, so "@فيصل." or "@فيصل،" still match فيصل.
 */
class Mentions
{
    public const PATTERN = '/@([\p{L}\p{N}_.-]+)/u';

    /**
     * @return array<int, string> The handles found, without trailing punctuation.
     */
    public static function extract(string $text): array
    {
        preg_match_all(self::PATTERN, $text, $matches);

        return array_values(array_filter(array_map(self::clean(...), $matches[1])));
    }

    /**
     * Strip punctuation that ends a sentence right after a mention.
     */
    public static function clean(string $handle): string
    {
        return rtrim($handle, '.-_');
    }

    /**
     * Loosen Arabic spelling differences (أ/إ/آ → ا, ة → ه, ى → ي) and treat "_" as a space.
     */
    public static function normalize(string $value): string
    {
        return mb_strtolower(trim(strtr(self::clean($value), ['_' => ' ', 'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي'])));
    }

    public static function same(string $first, string $second): bool
    {
        return self::normalize($first) === self::normalize($second);
    }
}
