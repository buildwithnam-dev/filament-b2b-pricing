<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Contracts;

interface Priceable
{
    /**
     * Base (list) price in minor units for the given currency.
     */
    public function getB2BBasePrice(?string $currency = null): int;

    /**
     * Human label shown in Filament selects and explain output.
     */
    public function getB2BLabel(): string;
}
