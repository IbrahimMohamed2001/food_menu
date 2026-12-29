<?php

use App\Support\Percentage;

it('converts percentages to basis points and back', function (string|int|float $percentage, int $basisPoints, string $decimal) {
    expect(Percentage::toBasisPoints($percentage))->toBe($basisPoints)
        ->and(Percentage::toDecimal($basisPoints))->toBe($decimal)
        ->and(Percentage::format($basisPoints))->toBe("{$decimal}%");
})->with([
    'whole' => ['14', 1400, '14'],
    'ends in zero' => [20, 2000, '20'],
    'one decimal' => ['12.5', 1250, '12.5'],
    'two decimals' => ['8.05', 805, '8.05'],
    'float that is inexact in binary' => [19.99, 1999, '19.99'],
    'zero' => [0, 0, '0'],
    'everything' => ['100', 10000, '100'],
]);
