<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Support\AmountParser;

it('parses decimal strings to minor units without floats', function (string $input, int $exponent, int $expected): void {
    expect(AmountParser::toMinorUnits($input, $exponent))->toBe($expected);
})->with([
    'GBP 9.50' => ['9.50', 2, 950],
    'GBP 9.5' => ['9.5', 2, 950],
    'GBP 10' => ['10', 2, 1000],
    'GBP 0.01' => ['0.01', 2, 1],
    'VND 95000' => ['95000', 0, 95000],
    'VND 95000.00' => ['95000.00', 0, 95000],
    'BHD 1.250' => ['1.250', 3, 1250],
]);

it('formats minor units to decimal strings', function (int $minor, int $exponent, string $expected): void {
    expect(AmountParser::fromMinorUnits($minor, $exponent))->toBe($expected);
})->with([
    'GBP 950' => [950, 2, '9.50'],
    'GBP 5' => [5, 2, '0.05'],
    'VND 95000' => [95000, 0, '95000'],
    'BHD 1250' => [1250, 3, '1.250'],
]);

it('parses and formats percentages as basis points', function (): void {
    expect(AmountParser::percentToBasisPoints('15'))->toBe(1500)
        ->and(AmountParser::percentToBasisPoints('12.5'))->toBe(1250)
        ->and(AmountParser::percentToBasisPoints('12.50'))->toBe(1250)
        ->and(AmountParser::basisPointsToPercent(1500))->toBe('15.00')
        ->and(AmountParser::basisPointsToPercent(1250))->toBe('12.50');
});
