<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages\CreateCustomerGroup;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages\EditCustomerGroup;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages\ListCustomerGroups;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\RelationManagers\MembersRelationManager;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Customer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::create([
        'name' => 'Admin',
        'email' => 'admin@test.local',
        'password' => bcrypt('password'),
    ]));
});

it('renders customer group list, create, and edit pages', function (): void {
    $group = CustomerGroup::create(['name' => 'Wholesale']);

    Livewire::test(ListCustomerGroups::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$group]);

    Livewire::test(CreateCustomerGroup::class)
        ->assertSuccessful()
        ->fillForm([
            'name' => 'VIP',
            'slug' => 'vip',
            'is_default' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(CustomerGroup::where('slug', 'vip')->exists())->toBeTrue();

    Livewire::test(EditCustomerGroup::class, ['record' => $group->getKey()])
        ->assertSuccessful()
        ->fillForm(['name' => 'Wholesale Updated'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($group->fresh()->name)->toBe('Wholesale Updated');
});

it('blocks deleting a customer group with price lists from the table action', function (): void {
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    PriceList::create([
        'name' => 'WS List',
        'code' => 'WS-LIST',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
    ]);

    Livewire::test(ListCustomerGroups::class)
        ->callTableAction('delete', $group)
        ->assertNotified();

    expect(CustomerGroup::find($group->id))->not->toBeNull();
});

it('attaches a member and moves them from their previous group', function (): void {
    $retail = CustomerGroup::create(['name' => 'Retail']);
    $vip = CustomerGroup::create(['name' => 'VIP']);
    $customer = Customer::factory()->create(['name' => 'Acme Corp']);
    $customer->assignToCustomerGroup($retail);

    Livewire::test(MembersRelationManager::class, [
        'ownerRecord' => $vip,
        'pageClass' => EditCustomerGroup::class,
    ])
        ->assertSuccessful()
        ->callTableAction('attach', data: [
            'customer_type' => $customer->getMorphClass(),
            'customer_id' => $customer->getKey(),
        ])
        ->assertHasNoTableActionErrors()
        ->assertNotified();

    expect($customer->fresh()->customerGroup()?->id)->toBe($vip->id)
        ->and($retail->members()->count())->toBe(0);
});
