<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Support;

use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\CustomerGroupMember;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Models\PriceListItemTier;

final class PackageModels
{
    /**
     * @return class-string<CustomerGroup>
     */
    public static function customerGroup(): string
    {
        /** @var class-string<CustomerGroup> $class */
        $class = config('b2b-pricing.models.customer_group', CustomerGroup::class);

        return $class;
    }

    /**
     * @return class-string<CustomerGroupMember>
     */
    public static function customerGroupMember(): string
    {
        /** @var class-string<CustomerGroupMember> $class */
        $class = config('b2b-pricing.models.customer_group_member', CustomerGroupMember::class);

        return $class;
    }

    /**
     * @return class-string<PriceList>
     */
    public static function priceList(): string
    {
        /** @var class-string<PriceList> $class */
        $class = config('b2b-pricing.models.price_list', PriceList::class);

        return $class;
    }

    /**
     * @return class-string<PriceListItem>
     */
    public static function priceListItem(): string
    {
        /** @var class-string<PriceListItem> $class */
        $class = config('b2b-pricing.models.price_list_item', PriceListItem::class);

        return $class;
    }

    /**
     * @return class-string<PriceListItemTier>
     */
    public static function priceListItemTier(): string
    {
        /** @var class-string<PriceListItemTier> $class */
        $class = config('b2b-pricing.models.price_list_item_tier', PriceListItemTier::class);

        return $class;
    }
}
