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
    'grouped thousands 1,234,567.89' => ['1,234,567.89', 2, 123456789],
    'grouped thousands 1,000' => ['1,000', 2, 100000],
    'BHD 1.250' => ['1.250', 3, 1250],
]);

it('rejects excess precision, invalid commas, and non-decimal strings', function (string $input, int $exponent): void {
    expect(AmountParser::toMinorUnits($input, $exponent))->toBeNull();
})->with([
    'GBP 9.999 (excess precision)' => ['9.999', 2],
    'VND 95000.5 (fraction on zero exponent)' => ['95000.5', 0],
    'VND 95000.00 (fraction on zero exponent)' => ['95000.00', 0],
    'BHD 1.2345 (excess precision)' => ['1.2345', 3],
    'decimal comma 9,50' => ['9,50', 2],
    'malformed grouping 12,3456' => ['12,3456', 2],
    'leading comma ,500' => [',500', 2],
    'scientific notation 1e3' => ['1e3', 2],
    'inner space 9 50' => ['9 50', 2],
    'non-numeric abc' => ['abc', 2],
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
        ->and(AmountParser::percentToBasisPoints('12.345'))->toBeNull()
        ->and(AmountParser::basisPointsToPercent(1500))->toBe('15.00')
        ->and(AmountParser::basisPointsToPercent(1250))->toBe('12.50');
});
