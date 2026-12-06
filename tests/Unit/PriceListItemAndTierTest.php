<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Models\PriceListItemTier;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use Illuminate\Validation\ValidationException;

it('rejects currency-bound adjustments on currency-agnostic lists for items and tiers', function (): void {
    $product = Product::factory()->create();
    $agnostic = PriceList::create(['name' => 'Any Currency', 'code' => 'ANY-10', 'scope' => PriceListScope::All, 'currency' => null]);

    expect(fn () => PriceListItem::create([
        'price_list_id' => $agnostic->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 500,
    ]))->toThrow(ValidationException::class);

    $item = PriceListItem::create([
        'price_list_id' => $agnostic->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000,
    ]);

    expect(fn () => PriceListItemTier::create([
        'price_list_item_id' => $item->id,
        'min_qty' => 10,
        'adjustment_type' => AdjustmentType::AmountOff,
        'value' => 100,
    ]))->toThrow(ValidationException::class);
});

it('validates item and tier bounds and orders tiers by min_qty', function (): void {
    $product = Product::factory()->create();
    $list = PriceList::create(['name' => 'USD', 'code' => 'USD-1', 'scope' => PriceListScope::All, 'currency' => 'USD']);

    expect(fn () => PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 10001,
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 500,
        'min_qty' => 0,
    ]))->toThrow(ValidationException::class);

    $item = PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 500,
    ]);

    expect(fn () => PriceListItemTier::create([
        'price_list_item_id' => $item->id,
        'min_qty' => 1,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 450,
    ]))->toThrow(ValidationException::class);

    $item->tiers()->create(['min_qty' => 50, 'adjustment_type' => AdjustmentType::Fixed, 'value' => 400]);
    $item->tiers()->create(['min_qty' => 10, 'adjustment_type' => AdjustmentType::Fixed, 'value' => 450]);

    expect($item->tiers->pluck('min_qty')->all())->toBe([10, 50]);
});
