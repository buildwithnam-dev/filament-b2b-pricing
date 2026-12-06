<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\UuidCustomer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

it('supports uuid host keys for customer group membership and customer-scope price lists', function (): void {
    Artisan::call('migrate:rollback');
    config()->set('b2b-pricing.morph_key_type', 'uuid');
    Artisan::call('migrate');

    expect(Schema::getColumnType('b2b_customer_group_members', 'customer_id'))->toBe('varchar')
        ->and(Schema::getColumnType('b2b_price_lists', 'customer_id'))->toBe('varchar')
        ->and(Schema::getColumnType('b2b_price_list_items', 'priceable_id'))->toBe('varchar');

    $customer = UuidCustomer::create([
        'name' => 'UUID Acme',
        'email' => 'uuid@acme.test',
    ]);

    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $customer->assignToCustomerGroup($group);

    $list = PriceList::create([
        'name' => 'UUID Customer List',
        'code' => 'UUID-1',
        'scope' => PriceListScope::Customer,
        'customer_type' => $customer->getMorphClass(),
        'customer_id' => $customer->id,
    ]);

    expect($customer->fresh()->customerGroup()?->id)->toBe($group->id)
        ->and($list->fresh()->customer_id)->toBe($customer->id)
        ->and($customer->priceLists)->toHaveCount(1);
});
