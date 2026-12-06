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
}
