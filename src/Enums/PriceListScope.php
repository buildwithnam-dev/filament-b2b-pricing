<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Enums;

enum PriceListScope: string
{
    case All = 'all';
    case Group = 'group';
    case Customer = 'customer';

    public function rank(): int
    {
        return match ($this) {
            self::Customer => 3,
            self::Group => 2,
            self::All => 1,
        };
    }

    public function label(): string
    {
        $label = __("b2b-pricing::b2b-pricing.enums.price_list_scope.{$this->value}");

        return is_string($label) ? $label : $this->value;
    }
}
