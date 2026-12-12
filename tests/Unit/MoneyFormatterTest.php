<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Support\MoneyFormatter;

it('returns expected minor-unit exponents for currencies and config overrides', function (): void {
    expect(MoneyFormatter::exponent('GBP'))->toBe(2)
        ->and(MoneyFormatter::exponent('USD'))->toBe(2)
        ->and(MoneyFormatter::exponent('vnd'))->toBe(0)
        ->and(MoneyFormatter::exponent('JPY'))->toBe(0)
        ->and(MoneyFormatter::exponent('KWD'))->toBe(3)
        ->and(MoneyFormatter::exponent(null))->toBe(2);

    config()->set('b2b-pricing.currency_exponents', ['GBP' => 3]);

    expect(MoneyFormatter::exponent('GBP'))->toBe(3);
});

it('formats money for exponent 0 (VND), exponent 2 (GBP), and null currency', function (): void {
    expect(MoneyFormatter::format(1200, 'GBP', 'en_GB'))->toBe('£12.00')
        ->and(MoneyFormatter::format(95000, 'VND', 'en_US'))->toContain('95,000')
        ->and(MoneyFormatter::format(1200, null))->toBe('12.00')
        ->and(MoneyFormatter::format(-50, null))->toBe('-0.50')
        ->and(MoneyFormatter::format(123456, null))->toBe('1,234.56');
});

it('formats basis points as percentages without floats', function (): void {
    expect(MoneyFormatter::formatBasisPoints(1500))->toBe('15.00%')
        ->and(MoneyFormatter::formatBasisPoints(1250))->toBe('12.50%')
        ->and(MoneyFormatter::formatBasisPoints(5))->toBe('0.05%');
});
