<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing;

use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;

final readonly class LoadedCandidates
{
    /**
     * @param  array<int, PriceList>  $listsById
     * @param  array<string, array<int, PriceListItem>>  $itemsByPriceableKey
     */
    public function __construct(
        public array $listsById,
        public array $itemsByPriceableKey,
    ) {}

    /**
     * @return list<Candidate>
     */
    public function candidatesForPriceable(string $morphClass, int|string $key): array
    {
        $items = $this->itemsByPriceableKey["{$morphClass}|{$key}"] ?? [];
        $candidates = [];

        foreach ($items as $listId => $item) {
            if (isset($this->listsById[$listId])) {
                $candidates[] = new Candidate($this->listsById[$listId], $item);
            }
        }

        return $candidates;
    }
}
