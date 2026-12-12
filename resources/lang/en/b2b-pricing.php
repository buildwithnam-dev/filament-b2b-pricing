<?php

declare(strict_types=1);

return [
    'enums' => [
        'price_list_scope' => [
            'all' => 'Everyone',
            'group' => 'Customer group',
            'customer' => 'Customer',
        ],
        'adjustment_type' => [
            'fixed' => 'Fixed price',
            'percent_off' => 'Percent off',
            'amount_off' => 'Amount off',
        ],
        'price_source' => [
            'base' => 'Base price',
            'customer' => 'Customer price list',
            'group' => 'Group price list',
            'all' => 'Global price list',
        ],
        'rounding_mode' => [
            'half_up' => 'Half up',
            'half_even' => 'Half even',
            'up' => 'Round up',
            'down' => 'Round down',
        ],
        'quantity_violation' => [
            'below_minimum' => 'Below minimum order quantity',
            'invalid_step' => 'Invalid quantity step',
        ],
    ],

    'statuses' => [
        'active' => 'Active',
        'scheduled' => 'Scheduled',
        'expired' => 'Expired',
        'inactive' => 'Inactive',
    ],

    'validation' => [
        'price_list' => [
            'scope_required' => 'A price list scope is required.',
            'group_required' => 'A customer group is required when scope is group.',
            'customer_not_allowed' => 'Customer target must be empty when scope is not customer.',
            'customer_required' => 'A customer is required when scope is customer.',
            'group_not_allowed' => 'Customer group must be empty when scope is not group.',
            'targets_not_allowed' => 'Customer group and customer must be empty when scope is all.',
            'ends_before_starts' => 'End date must be after start date.',
            'currency_null_with_bound_rows' => 'Cannot set currency to any while fixed or amount-off items or tiers exist.',
        ],
        'item' => [
            'percent_out_of_range' => 'Percent off must be between 0 and 10000 basis points (0% to 100%).',
            'negative_value' => 'Amount value must be zero or greater.',
            'min_qty' => 'Minimum quantity must be at least 1.',
            'qty_step' => 'Quantity step must be at least 1.',
            'currency_agnostic_bound_type' => 'Currency-agnostic price lists only allow percent-off adjustments.',
        ],
        'tier' => [
            'min_qty' => 'Tier minimum quantity must be at least 2.',
        ],
        'customer_group' => [
            'has_price_lists' => 'Cannot delete a customer group that has price lists.',
        ],
    ],

    'explain' => [
        'none' => 'None',
        'base_price' => 'Base price: :price (:label)',
        'customer_group' => 'Customer group: :group',
        'candidate_lists' => 'Candidate lists: :lists',
        'strategy' => 'Strategy: :strategy → :winner',
        'tier' => 'Tier: qty ≥ :min_qty → :adjustment',
        'item_adjustment' => 'Adjustment: :adjustment',
        'unit_price' => 'Unit price: :unit × :qty = :total',
        'quantity_rules_ok' => 'Quantity rules: MOQ :min_qty, step :step → OK',
        'quantity_rules_violation' => 'Quantity rules: MOQ :min_qty, step :step → :violations (next valid: :next_valid)',
        'adjustment_fixed' => 'Fixed :amount',
        'adjustment_percent_off' => ':percent off',
        'adjustment_amount_off' => ':amount off',
    ],
];
