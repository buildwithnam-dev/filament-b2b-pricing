<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Enums;

enum PriceSource: string
{
    case Base = 'base';
    case Customer = 'customer';
    case Group = 'group';
    case All = 'all';

    public function label(): string
    {
        $label = __("b2b-pricing::b2b-pricing.enums.price_source.{$this->value}");

        return is_string($label) ? $label : $this->value;
    }
}
