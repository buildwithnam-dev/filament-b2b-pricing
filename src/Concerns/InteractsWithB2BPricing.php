<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Concerns;

use BuildWithNam\B2BPricing\Facades\B2BPrice;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Pricing\PriceResult;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Illuminate\Database\Eloquent\Model;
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

    public function b2bPrice(?Model $customer = null, int $qty = 1, ?string $currency = null): PriceResult
    {
        $query = B2BPrice::for($customer)
            ->product($this)
            ->qty($qty);

        if ($currency !== null) {
            $query = $query->currency($currency);
        }

        return $query->get();
    }
}
