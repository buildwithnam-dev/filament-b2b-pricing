<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Enums\PriceSource;
use BuildWithNam\B2BPricing\Enums\QuantityViolation;
use BuildWithNam\B2BPricing\Enums\RoundingMode;
use Illuminate\Support\Facades\Lang;

it('ranks price list scopes by specificity', function (): void {
    expect(PriceListScope::Customer->rank())->toBe(3)
        ->and(PriceListScope::Group->rank())->toBe(2)
        ->and(PriceListScope::All->rank())->toBe(1);
});

it('identifies currency-bound adjustment types', function (): void {
    expect(AdjustmentType::Fixed->isCurrencyBound())->toBeTrue()
        ->and(AdjustmentType::AmountOff->isCurrencyBound())->toBeTrue()
        ->and(AdjustmentType::PercentOff->isCurrencyBound())->toBeFalse();
});

it('applies fixed and amount_off adjustments and clamps to zero', function (): void {
    expect(AdjustmentType::Fixed->apply(1000, 1500))->toBe(1500)
        ->and(AdjustmentType::Fixed->apply(1000, 0))->toBe(0)
        ->and(AdjustmentType::AmountOff->apply(1000, 250))->toBe(750)
        ->and(AdjustmentType::AmountOff->apply(1000, 2500))->toBe(0);
});

it('applies percent_off adjustments with integer rounding modes', function (int $base, int $bp, RoundingMode $mode, int $expected): void {
    expect(AdjustmentType::PercentOff->apply($base, $bp, $mode))->toBe($expected);
})->with([
    '0% off' => [1000, 0, RoundingMode::HalfUp, 1000],
    '100% off' => [1000, 10000, RoundingMode::HalfUp, 0],
    'base 0' => [0, 1500, RoundingMode::Up, 0],
    '999 with 15% off half_up' => [999, 1500, RoundingMode::HalfUp, 849],
    '999 with 15% off half_even' => [999, 1500, RoundingMode::HalfEven, 849],
    '999 with 15% off up' => [999, 1500, RoundingMode::Up, 850],
    '999 with 15% off down' => [999, 1500, RoundingMode::Down, 849],
    '100 with 12.50% off (87.5) half_up' => [100, 1250, RoundingMode::HalfUp, 88],
    '100 with 12.50% off (87.5) half_even rounds to even' => [100, 1250, RoundingMode::HalfEven, 88],
    '100 with 12.50% off (87.5) up' => [100, 1250, RoundingMode::Up, 88],
    '100 with 12.50% off (87.5) down' => [100, 1250, RoundingMode::Down, 87],
    '100 with 13.50% off (86.5) half_up' => [100, 1350, RoundingMode::HalfUp, 87],
    '100 with 13.50% off (86.5) half_even rounds to even' => [100, 1350, RoundingMode::HalfEven, 86],
    '100 with 13.50% off (86.5) up' => [100, 1350, RoundingMode::Up, 87],
    '100 with 13.50% off (86.5) down' => [100, 1350, RoundingMode::Down, 86],
]);

it('provides translated labels for every enum in en and vi without fallback', function (): void {
    $groups = [
        'price_list_scope' => PriceListScope::cases(),
        'adjustment_type' => AdjustmentType::cases(),
        'price_source' => PriceSource::cases(),
        'rounding_mode' => RoundingMode::cases(),
        'quantity_violation' => QuantityViolation::cases(),
    ];

    foreach ($groups as $group => $cases) {
        foreach ($cases as $case) {
            $key = "b2b-pricing::b2b-pricing.enums.{$group}.{$case->value}";

            expect(Lang::has($key, 'en', false))->toBeTrue()
                ->and(Lang::has($key, 'vi', false))->toBeTrue();

            app()->setLocale('en');
            expect($case->label())->not->toStartWith('b2b-pricing::');

            app()->setLocale('vi');
            expect($case->label())->not->toStartWith('b2b-pricing::');
        }
    }

    app()->setLocale('en');
});
