<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Enums\PriceSource;
use BuildWithNam\B2BPricing\Enums\QuantityViolation;
use BuildWithNam\B2BPricing\Enums\RoundingMode;
use BuildWithNam\B2BPricing\Exceptions\QuantityViolationException;
use BuildWithNam\B2BPricing\Facades\B2BPrice;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Models\PriceListItemTier;
use BuildWithNam\B2BPricing\Pricing\Candidate;
use BuildWithNam\B2BPricing\Pricing\Strategies\SpecificityStrategy;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Customer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Variant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

// Edge case 1
it('returns the base price with source Base when no price lists exist', function (): void {
    $product = Product::factory()->create(['name' => 'Olive Oil 5L', 'price' => 1200]);
    $customer = Customer::factory()->create();

    $result = B2BPrice::for($customer)
        ->product($product)
        ->qty(3)
        ->currency('GBP')
        ->get();

    expect($result->basePrice)->toBe(1200)
        ->and($result->unitPrice)->toBe(1200)
        ->and($result->quantity)->toBe(3)
        ->and($result->lineTotal)->toBe(3600)
        ->and($result->currency)->toBe('GBP')
        ->and($result->source)->toBe(PriceSource::Base)
        ->and($result->priceList)->toBeNull()
        ->and($result->item)->toBeNull()
        ->and($result->tier)->toBeNull()
        ->and($result->minQty)->toBe(1)
        ->and($result->qtyStep)->toBe(1)
        ->and($result->isOrderable())->toBeTrue()
        ->and($result->discountAmount())->toBe(0)
        ->and($result->discountPercentBp())->toBe(0);
});

// Edge case 2
it('uses the default group for guest customers when enabled and ignores it when disabled', function (): void {
    $product = Product::factory()->create(['price' => 1000]);
    $defaultGroup = CustomerGroup::create(['name' => 'Retail', 'is_default' => true]);

    $list = PriceList::create([
        'name' => 'Retail List',
        'code' => 'RETAIL-GBP',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $defaultGroup->id,
        'currency' => 'GBP',
    ]);

    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000,
    ]);

    $withDefault = B2BPrice::for(null)->product($product)->currency('GBP')->get();

    expect($withDefault->unitPrice)->toBe(900)
        ->and($withDefault->source)->toBe(PriceSource::Group)
        ->and($withDefault->customerGroup?->id)->toBe($defaultGroup->id);

    config()->set('b2b-pricing.guest_uses_default_group', false);

    $withoutDefault = B2BPrice::for(null)->product($product)->currency('GBP')->get();

    expect($withoutDefault->unitPrice)->toBe(1000)
        ->and($withoutDefault->source)->toBe(PriceSource::Base)
        ->and($withoutDefault->customerGroup)->toBeNull();
});

// Edge case 3
it('falls back to the default group when a customer has no membership', function (): void {
    $product = Product::factory()->create(['price' => 2000]);
    $customer = Customer::factory()->create();
    $defaultGroup = CustomerGroup::create(['name' => 'Standard', 'is_default' => true]);

    $list = PriceList::create([
        'name' => 'Standard List',
        'code' => 'STD-GBP',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $defaultGroup->id,
        'currency' => 'GBP',
    ]);

    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::AmountOff,
        'value' => 250,
    ]);

    $result = B2BPrice::for($customer)->product($product)->currency('GBP')->get();

    expect($result->unitPrice)->toBe(1750)
        ->and($result->source)->toBe(PriceSource::Group)
        ->and($result->customerGroup?->id)->toBe($defaultGroup->id);
});

// Edge case 4
it('prefers a customer price list over a higher-priority group list', function (): void {
    $product = Product::factory()->create(['price' => 1000]);
    $customer = Customer::factory()->create();
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $customer->assignToCustomerGroup($group);

    $groupList = PriceList::create([
        'name' => 'Wholesale',
        'code' => 'WHOLESALE',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
        'currency' => 'GBP',
        'priority' => 999,
    ]);
    PriceListItem::create([
        'price_list_id' => $groupList->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 700,
    ]);

    $customerList = PriceList::create([
        'name' => 'VIP Customer',
        'code' => 'VIP-CUST',
        'scope' => PriceListScope::Customer,
        'customer_type' => $customer->getMorphClass(),
        'customer_id' => $customer->id,
        'currency' => 'GBP',
        'priority' => 1,
    ]);
    PriceListItem::create([
        'price_list_id' => $customerList->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 800,
    ]);

    $result = B2BPrice::for($customer)->product($product)->currency('GBP')->get();

    expect($result->unitPrice)->toBe(800)
        ->and($result->source)->toBe(PriceSource::Customer)
        ->and($result->priceList?->id)->toBe($customerList->id);
});

// Edge case 5
it('picks higher priority within the same scope and newer id on priority ties', function (): void {
    $product = Product::factory()->create(['price' => 1000]);

    $low = PriceList::create([
        'name' => 'Low',
        'code' => 'ALL-LOW',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
        'priority' => 5,
    ]);
    PriceListItem::create([
        'price_list_id' => $low->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 900,
    ]);

    $olderSamePriority = PriceList::create([
        'name' => 'High Old',
        'code' => 'ALL-HIGH-1',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
        'priority' => 10,
    ]);
    PriceListItem::create([
        'price_list_id' => $olderSamePriority->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 850,
    ]);

    $newerSamePriority = PriceList::create([
        'name' => 'High New',
        'code' => 'ALL-HIGH-2',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
        'priority' => 10,
    ]);
    PriceListItem::create([
        'price_list_id' => $newerSamePriority->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 820,
    ]);

    $result = B2BPrice::product($product)->currency('GBP')->get();

    expect($result->unitPrice)->toBe(820)
        ->and($result->priceList?->id)->toBe($newerSamePriority->id);
});

// Edge case 7
it('ignores inactive, soft-deleted, future, and expired lists with inclusive starts_at and exclusive ends_at', function (): void {
    $product = Product::factory()->create(['price' => 1000]);
    $now = CarbonImmutable::parse('2026-06-15 12:00:00');

    $inactive = PriceList::create([
        'name' => 'Inactive',
        'code' => 'INACTIVE',
        'scope' => PriceListScope::All,
        'is_active' => false,
    ]);
    $deleted = PriceList::create([
        'name' => 'Deleted',
        'code' => 'DELETED',
        'scope' => PriceListScope::All,
    ]);
    $future = PriceList::create([
        'name' => 'Future',
        'code' => 'FUTURE',
        'scope' => PriceListScope::All,
        'starts_at' => $now->addSecond(),
    ]);
    $expired = PriceList::create([
        'name' => 'Expired',
        'code' => 'EXPIRED',
        'scope' => PriceListScope::All,
        'ends_at' => $now, // exclusive
    ]);

    foreach ([$inactive, $deleted, $future, $expired] as $list) {
        PriceListItem::create([
            'price_list_id' => $list->id,
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 5000,
        ]);
    }
    $deleted->delete();

    expect(B2BPrice::product($product)->at($now)->get()->source)->toBe(PriceSource::Base);

    $exactStart = PriceList::create([
        'name' => 'Exact Start',
        'code' => 'EXACT-START',
        'scope' => PriceListScope::All,
        'starts_at' => $now, // inclusive
        'ends_at' => $now->addSecond(),
    ]);
    PriceListItem::create([
        'price_list_id' => $exactStart->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 2000,
    ]);

    $result = B2BPrice::product($product)->at($now)->get();

    expect($result->unitPrice)->toBe(800)
        ->and($result->priceList?->id)->toBe($exactStart->id);
});

// Edge case 8 & 21 & 22
it('matches currency-agnostic lists for any currency and prefers currency-specific lists over agnostic ones', function (): void {
    $product = Product::factory()->create(['price' => 1000]);

    $agnostic = PriceList::create([
        'name' => 'Agnostic',
        'code' => 'ALL-ANY',
        'scope' => PriceListScope::All,
        'currency' => null,
        'priority' => 100,
    ]);
    PriceListItem::create([
        'price_list_id' => $agnostic->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000,
    ]);

    $gbpList = PriceList::create([
        'name' => 'GBP List',
        'code' => 'ALL-GBP',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
        'priority' => 1,
    ]);
    PriceListItem::create([
        'price_list_id' => $gbpList->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 750,
    ]);

    // Edge case 8: GBP ignored when requesting USD; falls back to agnostic
    $usdResult = B2BPrice::product($product)->currency('USD')->get();
    expect($usdResult->unitPrice)->toBe(900)
        ->and($usdResult->priceList?->id)->toBe($agnostic->id);

    // Edge case 22: GBP beats agnostic even with lower priority
    $gbpResult = B2BPrice::product($product)->currency('gbp')->get();
    expect($gbpResult->unitPrice)->toBe(750)
        ->and($gbpResult->currency)->toBe('GBP')
        ->and($gbpResult->priceList?->id)->toBe($gbpList->id);

    // Edge case 21: null currency only matches agnostic lists even when default_currency is configured
    config()->set('b2b-pricing.default_currency', 'GBP');

    $defaultedResult = B2BPrice::product($product)->get();
    expect($defaultedResult->unitPrice)->toBe(750)
        ->and($defaultedResult->currency)->toBe('GBP')
        ->and($defaultedResult->priceList?->id)->toBe($gbpList->id);

    $shortcutDefaulted = $product->b2bPrice(currency: null);
    expect($shortcutDefaulted->unitPrice)->toBe(750)
        ->and($shortcutDefaulted->currency)->toBe('GBP');

    $nullResult = B2BPrice::product($product)->currency(null)->get();
    expect($nullResult->unitPrice)->toBe(900)
        ->and($nullResult->currency)->toBeNull()
        ->and($nullResult->priceList?->id)->toBe($agnostic->id);
});

// Edge case 9
it('selects the highest matching quantity tier on boundaries, between tiers, above max, and below min', function (int $qty, int $expectedPrice, ?int $expectedTierMinQty): void {
    $product = Product::factory()->create(['price' => 1000]);
    $list = PriceList::create([
        'name' => 'Tiered',
        'code' => 'TIERED',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
    ]);
    $item = PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 950,
    ]);
    PriceListItemTier::create([
        'price_list_item_id' => $item->id,
        'min_qty' => 10,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000, // 900
    ]);
    PriceListItemTier::create([
        'price_list_item_id' => $item->id,
        'min_qty' => 50,
        'adjustment_type' => AdjustmentType::AmountOff,
        'value' => 200, // 800
    ]);

    $result = B2BPrice::product($product)->qty($qty)->currency('GBP')->get();

    expect($result->unitPrice)->toBe($expectedPrice)
        ->and($result->tier?->min_qty)->toBe($expectedTierMinQty);
})->with([
    'below first tier (1)' => [1, 950, null],
    'below first tier (9)' => [9, 950, null],
    'exact first tier (10)' => [10, 900, 10],
    'between tiers (25)' => [25, 900, 10],
    'exact second tier (50)' => [50, 800, 50],
    'above highest tier (200)' => [200, 800, 50],
]);

// Edge case 10
it('handles 0% and 100% percent_off, clamps amount_off to 0, and allows fixed above base', function (AdjustmentType $type, int $value, int $expectedUnitPrice): void {
    $product = Product::factory()->create(['price' => 1000]);
    $list = PriceList::create([
        'name' => 'Adjustments',
        'code' => 'ADJ-GBP',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
    ]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => $type,
        'value' => $value,
    ]);

    $result = B2BPrice::product($product)->currency('GBP')->get();

    expect($result->unitPrice)->toBe($expectedUnitPrice);
})->with([
    '0% off' => [AdjustmentType::PercentOff, 0, 1000],
    '100% off' => [AdjustmentType::PercentOff, 10000, 0],
    'amount_off larger than base' => [AdjustmentType::AmountOff, 2500, 0],
    'fixed higher than base' => [AdjustmentType::Fixed, 1500, 1500],
]);

// Edge case 11
it('applies configured rounding modes to percentage pricing', function (int $base, int $basisPoints, RoundingMode $mode, int $expected): void {
    config()->set('b2b-pricing.rounding', $mode->value);

    $product = Product::factory()->create(['price' => $base]);
    $list = PriceList::create([
        'name' => 'Rounding',
        'code' => 'ROUND',
        'scope' => PriceListScope::All,
    ]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => $basisPoints,
    ]);

    expect(B2BPrice::product($product)->get()->unitPrice)->toBe($expected);
})->with([
    // 999 * 0.85 = 849.15
    '999 @ 15% half_up' => [999, 1500, RoundingMode::HalfUp, 849],
    '999 @ 15% half_even' => [999, 1500, RoundingMode::HalfEven, 849],
    '999 @ 15% up' => [999, 1500, RoundingMode::Up, 850],
    '999 @ 15% down' => [999, 1500, RoundingMode::Down, 849],
    // 100 * 0.875 = 87.5 (odd quotient 87)
    '100 @ 12.5% half_up' => [100, 1250, RoundingMode::HalfUp, 88],
    '100 @ 12.5% half_even (odd)' => [100, 1250, RoundingMode::HalfEven, 88],
    // 100 * 0.865 = 86.5 (even quotient 86)
    '100 @ 13.5% half_even (even)' => [100, 1350, RoundingMode::HalfEven, 86],
]);

// Edge case 12
it('reports MOQ and step violations and computes nextValidQuantity', function (?int $minQty, ?int $qtyStep, int $qty, array $expectedViolations, int $expectedNext): void {
    $product = Product::factory()->create(['price' => 1000]);
    $list = PriceList::create([
        'name' => 'MOQ',
        'code' => 'MOQ',
        'scope' => PriceListScope::All,
    ]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000,
        'min_qty' => $minQty,
        'qty_step' => $qtyStep,
    ]);

    $result = B2BPrice::product($product)->qty($qty)->get();

    expect($result->violations)->toBe($expectedViolations)
        ->and($result->isOrderable())->toBe($expectedViolations === [])
        ->and($result->nextValidQuantity())->toBe($expectedNext);

    if ($expectedViolations !== []) {
        expect(fn () => $result->assertOrderable())->toThrow(QuantityViolationException::class);
    } else {
        $result->assertOrderable();
    }
})->with([
    'MOQ only: below' => [10, null, 4, [QuantityViolation::BelowMinimum], 10],
    'MOQ only: valid' => [10, null, 10, [], 10],
    'step only: below effective min_qty (3 < 5)' => [null, 5, 3, [QuantityViolation::BelowMinimum, QuantityViolation::InvalidStep], 5],
    'step only: valid (5)' => [null, 5, 5, [], 5],
    'step only: invalid between multiples (6)' => [null, 5, 6, [QuantityViolation::InvalidStep], 10],
    'step only: valid multiple (10)' => [null, 5, 10, [], 10],
    'explicit MOQ 1 + step 5: invalid (3)' => [1, 5, 3, [QuantityViolation::InvalidStep], 6],
    'explicit MOQ 1 + step 5: valid (6)' => [1, 5, 6, [], 6],
    'MOQ + step: below and invalid step' => [12, 12, 5, [QuantityViolation::BelowMinimum, QuantityViolation::InvalidStep], 12],
    'MOQ + step: exact MOQ' => [12, 12, 12, [], 12],
    'MOQ + step: invalid step above MOQ' => [12, 12, 13, [QuantityViolation::InvalidStep], 24],
    'MOQ + step: valid step' => [12, 12, 36, [], 36],
]);

// Edge case 13
it('throws InvalidArgumentException when quantity is less than 1', function (): void {
    $product = Product::factory()->create(['price' => 1000]);

    expect(fn () => B2BPrice::product($product)->qty(0))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => B2BPrice::many([[$product, 0]]))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $product->b2bPrice(qty: -1))
        ->toThrow(InvalidArgumentException::class);
});

// Edge case 14
it('executes the exact constant query budget in many() regardless of row count', function (): void {
    $customer = Customer::factory()->create();
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $customer->assignToCustomerGroup($group);

    $list = PriceList::create([
        'name' => 'Wholesale',
        'code' => 'WHOLESALE',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
    ]);

    $products = Product::factory()->count(25)->create(['price' => 1000]);
    $variants = Variant::factory()->count(25)->create(['price' => 500]);

    foreach ($products as $product) {
        $item = PriceListItem::create([
            'price_list_id' => $list->id,
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 1000,
        ]);
        PriceListItemTier::create([
            'price_list_item_id' => $item->id,
            'min_qty' => 10,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 2000,
        ]);
    }

    foreach ($variants as $variant) {
        PriceListItem::create([
            'price_list_id' => $list->id,
            'priceable_type' => $variant->getMorphClass(),
            'priceable_id' => $variant->id,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 1500,
        ]);
    }

    // 2 rows (2 priceable types):
    // 1 (group membership) + 0 (default skipped) + 1 (list headers) + 2 (items per type) + 1 (tiers) = 5 queries
    DB::enableQueryLog();
    DB::flushQueryLog();

    $smallBatch = B2BPrice::for($customer)->many([
        [$products[0], 10],
        [$variants[0], 5],
    ]);

    $smallCount = count(DB::getQueryLog());

    DB::flushQueryLog();

    $largeInput = [];
    foreach ($products as $index => $product) {
        $largeInput[] = [$product, 10];
        $largeInput[] = [$variants[$index], 5];
    }

    $largeBatch = B2BPrice::for($customer)->many($largeInput);
    $largeCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($smallBatch)->toHaveCount(2)
        ->and($largeBatch)->toHaveCount(50)
        ->and($smallCount)->toBe(5)
        ->and($largeCount)->toBe(5);
});

// Edge case 15
it('handles a priceable with base price 0', function (): void {
    $product = Product::factory()->create(['price' => 0]);
    $list = PriceList::create([
        'name' => 'Freebie',
        'code' => 'FREE',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
    ]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 2500,
    ]);

    $result = B2BPrice::product($product)->currency('GBP')->get();

    expect($result->unitPrice)->toBe(0)
        ->and($result->discountAmount())->toBe(0)
        ->and($result->discountPercentBp())->toBe(0);
});

// Edge case 23
it('isolates customer-scoped lists by morph type as well as id', function (): void {
    $customer = Customer::factory()->create();
    $product = Product::factory()->create(['price' => 1000]);

    $otherMorphList = PriceList::create([
        'name' => 'Other Customer Type',
        'code' => 'OTHER-MORPH',
        'scope' => PriceListScope::Customer,
        'customer_type' => 'App\\Models\\OtherCustomer',
        'customer_id' => $customer->id,
    ]);
    PriceListItem::create([
        'price_list_id' => $otherMorphList->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 5000,
    ]);

    $result = B2BPrice::for($customer)->product($product)->get();

    expect($result->source)->toBe(PriceSource::Base)
        ->and($result->unitPrice)->toBe(1000);
});

// Edge case 26
it('preserves input order in many() including duplicated priceables with different quantities', function (): void {
    $productA = Product::factory()->create(['price' => 1000]);
    $productB = Product::factory()->create(['price' => 2000]);

    $list = PriceList::create([
        'name' => 'Global',
        'code' => 'GLOBAL',
        'scope' => PriceListScope::All,
    ]);
    $itemA = PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $productA->getMorphClass(),
        'priceable_id' => $productA->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000, // 900
    ]);
    PriceListItemTier::create([
        'price_list_item_id' => $itemA->id,
        'min_qty' => 10,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 2500, // 750
    ]);

    $results = B2BPrice::many([
        [$productA, 1],
        [$productB, 2],
        [$productA, 10],
    ]);

    expect($results)->toHaveCount(3)
        ->and($results[0]->unitPrice)->toBe(900)
        ->and($results[0]->quantity)->toBe(1)
        ->and($results[1]->unitPrice)->toBe(2000)
        ->and($results[1]->source)->toBe(PriceSource::Base)
        ->and($results[2]->unitPrice)->toBe(750)
        ->and($results[2]->quantity)->toBe(10);
});

// Edge case 30
it('returns zero discountPercentBp when fixed price is above base and computes rounded basis points otherwise', function (): void {
    $product = Product::factory()->create(['price' => 1000]);
    $list = PriceList::create([
        'name' => 'GBP',
        'code' => 'GBP',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
    ]);
    $item = PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 1200,
    ]);

    $surcharge = B2BPrice::product($product)->currency('GBP')->get();
    expect($surcharge->discountAmount())->toBe(0)
        ->and($surcharge->discountPercentBp())->toBe(0);

    $item->update(['value' => 850]);
    $discounted = B2BPrice::product($product)->currency('GBP')->get();
    expect($discounted->discountAmount())->toBe(150)
        ->and($discounted->discountPercentBp())->toBe(1500);
});

it('keeps PriceQuery immutable, memoizes customer group, and supports b2bPrice() shortcut', function (): void {
    $customer = Customer::factory()->create();
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $customer->assignToCustomerGroup($group);
    $product = Product::factory()->create(['name' => 'Olive Oil 5L', 'price' => 1200]);

    $list = PriceList::create([
        'name' => 'Wholesale',
        'code' => 'WHOLESALE-2027',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
        'currency' => 'GBP',
        'priority' => 10,
    ]);
    $item = PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000,
        'min_qty' => 12,
        'qty_step' => 12,
    ]);
    PriceListItemTier::create([
        'price_list_item_id' => $item->id,
        'min_qty' => 50,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1500,
    ]);

    $baseQuery = B2BPrice::for($customer)->currency('GBP');
    $q1 = $baseQuery->product($product)->qty(60);

    expect($q1)->not->toBe($baseQuery);

    DB::enableQueryLog();
    DB::flushQueryLog();
    $r1 = $q1->get();
    $firstQueries = count(DB::getQueryLog());

    DB::flushQueryLog();
    $r2 = $baseQuery->product($product)->qty(12)->get();
    $secondQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    // Second call on the same builder skips the group membership query (1 fewer query)
    expect($secondQueries)->toBe($firstQueries - 1)
        ->and($r1->unitPrice)->toBe(1020)
        ->and($r2->unitPrice)->toBe(1080);

    // Shortcut on Priceable trait
    $shortcut = $product->b2bPrice($customer, 60, 'GBP');
    expect($shortcut->unitPrice)->toBe(1020)
        ->and($shortcut->lineTotal)->toBe(61200);

    // explain() and toArray()
    $explain = $r1->explain();
    expect($explain)->toBeArray()
        ->and(implode("\n", $explain))->toContain('Olive Oil 5L')
        ->and(implode("\n", $explain))->toContain('Wholesale')
        ->and(implode("\n", $explain))->toContain('WHOLESALE-2027')
        ->and(implode("\n", $explain))->toContain('15.00%')
        ->and($r1->toArray())->toMatchArray([
            'base_price' => 1200,
            'unit_price' => 1020,
            'quantity' => 60,
            'line_total' => 61200,
            'currency' => 'GBP',
            'source' => 'group',
            'orderable' => true,
        ]);
});

it('passes Candidate DTOs with priceList, item, and loaded tiers to ResolutionStrategy::select()', function (): void {
    $product = Product::factory()->create(['price' => 1000]);
    $list = PriceList::create([
        'name' => 'Global',
        'code' => 'GLOBAL',
        'scope' => PriceListScope::All,
    ]);
    $item = PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000,
    ]);
    PriceListItemTier::create([
        'price_list_item_id' => $item->id,
        'min_qty' => 10,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 2000,
    ]);

    $candidate = new Candidate($list, $item->load('tiers'));
    $selected = (new SpecificityStrategy)->select([$candidate], 1000, 10, RoundingMode::HalfUp);

    expect($selected)->toBeInstanceOf(Candidate::class)
        ->and($selected?->priceList->id)->toBe($list->id)
        ->and($selected?->item->id)->toBe($item->id)
        ->and($selected?->item->relationLoaded('tiers'))->toBeTrue();
});
