<?php

declare(strict_types=1);
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\CustomerGroupMember;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Models\PriceListItemTier;

return [
    'tables' => [
        'customer_groups' => 'b2b_customer_groups',
        'customer_group_members' => 'b2b_customer_group_members',
        'price_lists' => 'b2b_price_lists',
        'price_list_items' => 'b2b_price_list_items',
        'price_list_item_tiers' => 'b2b_price_list_item_tiers',
    ],

    'customers' => [],

    'priceables' => [],

    'morph_key_type' => 'int',

    'default_currency' => env('B2B_PRICING_CURRENCY'),

    'currencies' => ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'VND'],

    'currency_exponents' => [],

    'strategy' => 'specificity',

    'rounding' => 'half_up',

    'guest_uses_default_group' => true,

    'cache' => [
        'enabled' => false,
        'store' => null,
        'ttl' => 3600,
    ],

    'models' => [
        'customer_group' => CustomerGroup::class,
        'customer_group_member' => CustomerGroupMember::class,
        'price_list' => PriceList::class,
        'price_list_item' => PriceListItem::class,
        'price_list_item_tier' => PriceListItemTier::class,
    ],
];
