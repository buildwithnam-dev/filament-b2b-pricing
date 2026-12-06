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

        $numerator = $base * (10000 - $basisPoints);
        $quotient = intdiv($numerator, 10000);
        $remainder = $numerator % 10000;

        if ($remainder === 0) {
            return $quotient;
        }

        return match ($mode) {
            RoundingMode::Down => $quotient,
            RoundingMode::Up => $quotient + 1,
            RoundingMode::HalfUp => $remainder >= 5000 ? $quotient + 1 : $quotient,
            RoundingMode::HalfEven => match (true) {
                $remainder > 5000 => $quotient + 1,
                $remainder < 5000 => $quotient,
                default => ($quotient % 2 !== 0) ? $quotient + 1 : $quotient,
            },
        };
    }
}
