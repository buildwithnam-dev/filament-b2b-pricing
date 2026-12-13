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
            'invalid_amount' => 'Enter a valid amount with at most :decimals decimal places.',
            'invalid_percent' => 'Enter a valid percentage with at most 2 decimal places (e.g. 15 or 12.50).',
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

    'navigation' => [
        'group' => 'B2B Pricing',
    ],

    'labels' => [
        'deleted_record' => '(deleted)',
        'everyone' => 'Everyone',
        'any_currency' => 'Any',
    ],

    'resources' => [
        'customer_group' => [
            'label' => 'Customer group',
            'plural' => 'Customer groups',
            'fields' => [
                'name' => 'Name',
                'slug' => 'Slug',
                'description' => 'Description',
                'is_default' => 'Default group',
                'sort' => 'Sort',
                'members_count' => 'Members',
                'price_lists_count' => 'Price lists',
            ],
            'members' => [
                'title' => 'Members',
                'customer' => 'Customer',
                'customer_type' => 'Type',
                'attach' => 'Attach customer',
                'attach_description' => 'Attaching a customer who already belongs to another group will move them to this group.',
                'detach' => 'Detach',
                'attached_notification' => 'Customer attached to group.',
            ],
        ],
        'price_list' => [
            'label' => 'Price list',
            'plural' => 'Price lists',
            'sections' => [
                'general' => 'General',
                'target' => 'Target',
                'rules' => 'Rules & validity',
            ],
            'fields' => [
                'name' => 'Name',
                'code' => 'Code',
                'description' => 'Description',
                'scope' => 'Scope',
                'customer_group' => 'Customer group',
                'customer' => 'Customer',
                'target' => 'Target',
                'currency' => 'Currency',
                'priority' => 'Priority',
                'is_active' => 'Active',
                'starts_at' => 'Starts at',
                'ends_at' => 'Ends at',
                'items_count' => 'Items',
                'validity' => 'Status',
            ],
            'items' => [
                'title' => 'Price list items',
                'priceable' => 'Product',
                'adjustment_type' => 'Adjustment type',
                'adjustment' => 'Adjustment',
                'value' => 'Value',
                'value_percent_helper' => 'Percentage (0–100, up to 2 decimals, e.g. 15 or 12.50)',
                'value_money_helper' => 'Amount in :currency major units',
                'min_qty' => 'MOQ',
                'qty_step' => 'Qty step',
                'tiers_count' => 'Tiers',
                'tiers' => 'Quantity tiers',
                'tier_min_qty' => 'Min qty',
                'fixed_display' => 'Fixed :amount',
                'percent_off_display' => ':percent% off',
                'amount_off_display' => ':amount off',
            ],
        ],
    ],

    'preview' => [
        'action_label' => 'Preview price',
        'modal_heading' => 'Preview B2B price',
        'submit' => 'Calculate price',
        'fields' => [
            'customer' => 'Customer (optional)',
            'priceable' => 'Product',
            'quantity' => 'Quantity',
            'at' => 'Date & time',
            'currency' => 'Currency',
        ],
        'result' => [
            'unit_price' => 'Unit price',
            'line_total' => 'Line total',
            'source' => 'Source',
            'price_list' => 'Price list',
            'tier' => 'Tier',
            'violations' => 'Quantity warnings',
            'explain' => 'Resolution steps',
            'none' => 'None',
            'tier_label' => 'qty ≥ :min_qty',
        ],
    ],

    'install' => [
        'next_steps' => 'Next steps:',
        'step_contracts' => '1. Implement Priceable (with InteractsWithB2BPricing) and B2BCustomer (with HasB2BPricing) on your models.',
        'step_config' => '2. Register your customer and priceable models in config/b2b-pricing.php.',
        'step_plugin' => '3. Register B2BPricingPlugin::make() in your Filament PanelProvider.',
    ],
];
