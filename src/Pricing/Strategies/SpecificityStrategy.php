<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing\Strategies;

use BuildWithNam\B2BPricing\Contracts\ResolutionStrategy;
use BuildWithNam\B2BPricing\Enums\RoundingMode;
use BuildWithNam\B2BPricing\Pricing\Candidate;

final class SpecificityStrategy implements ResolutionStrategy
{
    public function name(): string
    {
        return 'specificity';
    }

    /**
     * @param  list<Candidate>  $candidates
     */
    public function select(
        array $candidates,
        int $basePrice,
        int $quantity,
        RoundingMode $rounding,
    ): ?Candidate {
        if ($candidates === []) {
            return null;
        }

        usort($candidates, static function (Candidate $a, Candidate $b): int {
            $scopeCompare = $b->priceList->scope->rank() <=> $a->priceList->scope->rank();
            if ($scopeCompare !== 0) {
                return $scopeCompare;
            }

            $currencyCompare = ($b->priceList->currency !== null ? 1 : 0) <=> ($a->priceList->currency !== null ? 1 : 0);
            if ($currencyCompare !== 0) {
                return $currencyCompare;
            }

            $priorityCompare = $b->priceList->priority <=> $a->priceList->priority;
            if ($priorityCompare !== 0) {
                return $priorityCompare;
            }

            return $b->priceList->id <=> $a->priceList->id;
        });

        return $candidates[0];
    }
}
