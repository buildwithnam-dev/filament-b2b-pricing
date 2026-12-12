<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Enums;

enum RoundingMode: string
{
    case HalfUp = 'half_up';
    case HalfEven = 'half_even';
    case Up = 'up';
    case Down = 'down';

    public function label(): string
    {
        $label = __("b2b-pricing::b2b-pricing.enums.rounding_mode.{$this->value}");

        return is_string($label) ? $label : $this->value;
    }

    public function divideAndRound(int $numerator, int $denominator): int
    {
        if ($denominator <= 0) {
            throw new \InvalidArgumentException('Denominator must be greater than zero.');
        }

        $quotient = intdiv($numerator, $denominator);
        $remainder = $numerator % $denominator;

        if ($remainder === 0) {
            return $quotient;
        }

        $doubleRemainder = $remainder * 2;

        return match ($this) {
            self::Down => $quotient,
            self::Up => $quotient + 1,
            self::HalfUp => $doubleRemainder >= $denominator ? $quotient + 1 : $quotient,
            self::HalfEven => match (true) {
                $doubleRemainder > $denominator => $quotient + 1,
                $doubleRemainder < $denominator => $quotient,
                default => ($quotient % 2 !== 0) ? $quotient + 1 : $quotient,
            },
        };
    }
}
