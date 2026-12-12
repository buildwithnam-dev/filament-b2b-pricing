<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Contracts;

use BuildWithNam\B2BPricing\Enums\RoundingMode;
use BuildWithNam\B2BPricing\Pricing\Candidate;

interface ResolutionStrategy
{
    public function name(): string;

    /**
     * Pick the winning candidate, or null if none.
     *
     * @param  list<Candidate>  $candidates
     */
    public function select(
        array $candidates,
        int $basePrice,
        int $quantity,
        RoundingMode $rounding,
    ): ?Candidate;
}
