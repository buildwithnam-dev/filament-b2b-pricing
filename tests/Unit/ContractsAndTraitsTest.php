<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Contracts\B2BCustomer;
use BuildWithNam\B2BPricing\Contracts\Priceable;
use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Customer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Variant;

it('implements contracts on fixture models and exposes morph relations', function (): void {
    $product = Product::factory()->create(['name' => 'Olive Oil', 'price' => 1200]);
    $variant = Variant::factory()->create(['name' => 'Olive Oil 5L', 'price' => 4500]);
    $customer = Customer::factory()->create(['name' => 'Acme Corp']);

    expect($product)->toBeInstanceOf(Priceable::class)
        ->and($variant)->toBeInstanceOf(Priceable::class)
        ->and($customer)->toBeInstanceOf(B2BCustomer::class)
        ->and($product->getB2BBasePrice('GBP'))->toBe(1200)
        ->and($product->getB2BLabel())->toBe('Olive Oil')
        ->and($customer->getB2BCustomerLabel())->toBe('Acme Corp');

    $list = PriceList::create([
        'name' => 'Acme Special',
        'code' => 'ACME-1',
        'scope' => PriceListScope::Customer,
        'customer_type' => $customer->getMorphClass(),
        'customer_id' => $customer->id,
        'currency' => 'GBP',
    ]);

    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1000,
    ]);

    expect($customer->priceLists)->toHaveCount(1)
        ->and($product->priceListItems)->toHaveCount(1);
});

it('assigns, switches, and removes customer group membership via trait', function (): void {
    $customer = Customer::factory()->create();
    $retail = CustomerGroup::create(['name' => 'Retail']);
    $vip = CustomerGroup::create(['name' => 'VIP']);

    expect($customer->customerGroup())->toBeNull();

    $customer->assignToCustomerGroup($retail);
    expect($customer->customerGroup()?->id)->toBe($retail->id);

    $customer->assignToCustomerGroup($vip->id);
    expect($customer->customerGroup()?->id)->toBe($vip->id);

    $customer->assignToCustomerGroup(null);
    expect($customer->customerGroup())->toBeNull();
});
