<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Contracts;

use BuildWithNam\B2BPricing\Enums\RoundingMode;
use BuildWithNam\B2BPricing\Models\PriceList;

interface ResolutionStrategy
{
    public function name(): string;

    /**
     * Pick the winning price list from the candidates, or null if none.
     *
     * @param  list<PriceList>  $candidates
     */
    public function select(
        array $candidates,
        int $basePrice,
        int $quantity,
        RoundingMode $rounding,
    ): ?PriceList;
}
