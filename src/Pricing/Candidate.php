<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing;

use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;

final readonly class Candidate
{
    public function __construct(
        public PriceList $priceList,
        public PriceListItem $item,
    ) {}
}
