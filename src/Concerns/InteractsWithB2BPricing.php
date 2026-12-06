<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Concerns;

use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait InteractsWithB2BPricing
{
    /**
     * @return MorphMany<PriceListItem, $this>
     */
    public function priceListItems(): MorphMany
    {
        return $this->morphMany(PackageModels::priceListItem(), 'priceable');
    }
}
