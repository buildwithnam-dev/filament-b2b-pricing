<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Enums;

enum AdjustmentType: string
{
    case Fixed = 'fixed';
    case PercentOff = 'percent_off';
    case AmountOff = 'amount_off';

    public function isCurrencyBound(): bool
    {
        return match ($this) {
            self::Fixed, self::AmountOff => true,
            self::PercentOff => false,
        };
    }

    public function apply(int $base, int $value, RoundingMode $mode = RoundingMode::HalfUp): int
    {
        return match ($this) {
            self::Fixed => max(0, $value),
            self::AmountOff => max(0, $base - $value),
            self::PercentOff => $this->applyPercentOff($base, $value, $mode),
        };
    }

    public function label(): string
    {
        $label = __("b2b-pricing::b2b-pricing.enums.adjustment_type.{$this->value}");

        return is_string($label) ? $label : $this->value;
    }

    private function applyPercentOff(int $base, int $basisPoints, RoundingMode $mode): int
    {
        if ($base <= 0 || $basisPoints >= 10000) {
            return 0;
        }

        return $mode->divideAndRound($base * (10000 - $basisPoints), 10000);
    }
}
