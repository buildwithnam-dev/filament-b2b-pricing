<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Enums;

enum QuantityViolation: string
{
    case BelowMinimum = 'below_minimum';
    case InvalidStep = 'invalid_step';

    public function label(): string
    {
        $label = __("b2b-pricing::b2b-pricing.enums.quantity_violation.{$this->value}");

        return is_string($label) ? $label : $this->value;
    }
}
