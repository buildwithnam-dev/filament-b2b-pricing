<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing\Strategies;

use BuildWithNam\B2BPricing\Contracts\ResolutionStrategy;
use BuildWithNam\B2BPricing\Enums\RoundingMode;
use BuildWithNam\B2BPricing\Models\PriceList;

final class SpecificityStrategy implements ResolutionStrategy
{
    public function name(): string
    {
        return 'specificity';
    }

    /**
     * @param  list<PriceList>  $candidates
     */
    public function select(
        array $candidates,
        int $basePrice,
        int $quantity,
        RoundingMode $rounding,
    ): ?PriceList {
        if ($candidates === []) {
            return null;
        }

        usort($candidates, static function (PriceList $a, PriceList $b): int {
            $scopeCompare = $b->scope->rank() <=> $a->scope->rank();
            if ($scopeCompare !== 0) {
                return $scopeCompare;
            }

            $currencyCompare = ($b->currency !== null ? 1 : 0) <=> ($a->currency !== null ? 1 : 0);
            if ($currencyCompare !== 0) {
                return $currencyCompare;
            }

            $priorityCompare = $b->priority <=> $a->priority;
            if ($priorityCompare !== 0) {
                return $priorityCompare;
            }

            return $b->id <=> $a->id;
        });

        return $candidates[0];
    }
}
