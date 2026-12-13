<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Filament\Actions\PreviewPriceAction;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\CreatePriceList;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\EditPriceList;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\ListPriceLists;
use BuildWithNam\B2BPricing\Filament\Support\MorphConfig;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Customer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::create([
        'name' => 'Admin',
        'email' => 'admin@test.local',
        'password' => bcrypt('password'),
    ]));
});

it('renders price list pages and switches target fields live by scope', function (): void {
    $list = PriceList::create([
        'name' => 'Summer All',
        'code' => 'SUMMER',
        'scope' => PriceListScope::All,
        'currency' => 'GBP',
    ]);

    Livewire::test(ListPriceLists::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$list]);

    Livewire::test(CreatePriceList::class)
        ->assertSuccessful()
        ->assertFormFieldIsHidden('customer_group_id')
        ->assertFormFieldIsHidden('customer_type')
        ->fillForm(['scope' => PriceListScope::Group->value])
        ->assertFormFieldIsVisible('customer_group_id')
        ->assertFormFieldIsHidden('customer_type')
        ->fillForm(['scope' => PriceListScope::Customer->value])
        ->assertFormFieldIsHidden('customer_group_id')
        ->assertFormFieldIsVisible('customer_type');
});

it('creates, edits, and deletes price lists for each scope', function (): void {
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $customer = Customer::factory()->create(['name' => 'Acme']);

    // Scope: All
    Livewire::test(CreatePriceList::class)
        ->fillForm([
            'name' => 'Global Sale',
            'code' => 'GLOBAL-1',
            'scope' => PriceListScope::All->value,
            'currency' => 'GBP',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // Scope: Group
    Livewire::test(CreatePriceList::class)
        ->fillForm([
            'name' => 'Wholesale List',
            'code' => 'WS-1',
            'scope' => PriceListScope::Group->value,
            'customer_group_id' => $group->id,
            'currency' => 'GBP',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    // Scope: Customer
    Livewire::test(CreatePriceList::class)
        ->fillForm([
            'name' => 'Acme Special',
            'code' => 'ACME-1',
            'scope' => PriceListScope::Customer->value,
            'customer_type' => $customer->getMorphClass(),
            'customer_id' => $customer->id,
            'currency' => 'GBP',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $acmeList = PriceList::where('code', 'ACME-1')->firstOrFail();

    Livewire::test(EditPriceList::class, ['record' => $acmeList->getKey()])
        ->assertSuccessful()
        ->fillForm(['name' => 'Acme VIP'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($acmeList->fresh()->name)->toBe('Acme VIP');

    Livewire::test(ListPriceLists::class)
        ->callTableAction('delete', $acmeList);

    expect($acmeList->fresh()->trashed())->toBeTrue();
});

it('previews a calculated B2B price in the modal', function (): void {
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $customer = Customer::factory()->create(['name' => 'Acme']);
    $customer->assignToCustomerGroup($group);

    $product = Product::factory()->create(['name' => 'Olive Oil 5L', 'price' => 1200]);

    $list = PriceList::create([
        'name' => 'Wholesale 2027',
        'code' => 'WS-2027',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
        'currency' => 'GBP',
    ]);

    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => $product->id,
        'adjustment_type' => AdjustmentType::PercentOff,
        'value' => 1500,
    ]);

    $modalHtml = Livewire::test(ListPriceLists::class)
        ->callAction(PreviewPriceAction::class, data: [
            'customer' => MorphConfig::encodeKey($customer),
            'priceable' => MorphConfig::encodeKey($product),
            'quantity' => 10,
            'currency' => 'GBP',
        ])
        ->assertHasNoActionErrors()
        ->assertActionHalted(PreviewPriceAction::class)
        ->getMountedActionModalHtml();

    expect($modalHtml)
        ->toContain('WS-2027')
        ->toContain('10.20')
        ->toContain('102.00');
});
