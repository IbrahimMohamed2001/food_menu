<?php

namespace App\Support;

/**
 * Percentages are stored as integer basis points: 1400 means 14%, and 1250 means 12.5%.
 */
final class Percentage
{
    /**
     * Convert a percentage such as "12.5" into basis points (1250). It has at most two decimals.
     */
    public static function toBasisPoints(string|int|float $percentage): int
    {
        return (int) round((float) $percentage * 100);
    }

    /**
     * Convert basis points into a plain decimal string ("12.5") suitable for form inputs.
     */
    public static function toDecimal(int $basisPoints): string
    {
        return rtrim(rtrim(sprintf('%d.%02d', intdiv($basisPoints, 100), $basisPoints % 100), '0'), '.');
    }

    /**
     * Format basis points for display, e.g. "12.5%".
     */
    public static function format(int $basisPoints): string
    {
        return self::toDecimal($basisPoints).'%';
    }

    /**
     * Represent basis points in API responses.
     *
     * @return array{basis_points: int, formatted: string}
     */
    public static function toArray(int $basisPoints): array
    {
        return [
            'basis_points' => $basisPoints,
            'formatted' => self::format($basisPoints),
        ];
    }
}
