<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\EditPriceList;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\RelationManagers\ItemsRelationManager;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\User;
use Filament\Actions\CreateAction;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::create([
        'name' => 'Admin',
        'email' => 'admin@test.local',
        'password' => bcrypt('password'),
    ]));
});

it('parses GBP major units and percentages as strings into minor units and basis points', function (): void {
    $list = PriceList::create(['name' => 'UK', 'code' => 'UK-1', 'scope' => PriceListScope::All, 'currency' => 'GBP']);
    $productA = Product::factory()->create(['name' => 'Product A']);
    $productB = Product::factory()->create(['name' => 'Product B']);

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $list,
        'pageClass' => EditPriceList::class,
    ])
        ->assertSuccessful()
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $productA->getMorphClass(),
            'priceable_id' => $productA->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '9.50',
            'tiers' => [],
        ])
        ->assertHasNoTableActionErrors()
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $productB->getMorphClass(),
            'priceable_id' => $productB->id,
            'adjustment_type' => AdjustmentType::PercentOff->value,
            'value' => '15',
            'tiers' => [],
        ])
        ->assertHasNoTableActionErrors();

    $itemA = PriceListItem::where('priceable_id', $productA->id)->firstOrFail();
    $itemB = PriceListItem::where('priceable_id', $productB->id)->firstOrFail();

    expect($itemA->value)->toBe(950)
        ->and($itemB->value)->toBe(1500);
});

it('parses VND zero-exponent amounts into integer minor units', function (): void {
    $list = PriceList::create(['name' => 'VN', 'code' => 'VN-1', 'scope' => PriceListScope::All, 'currency' => 'VND']);
    $product = Product::factory()->create(['name' => 'Olive Oil']);

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $list,
        'pageClass' => EditPriceList::class,
    ])
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '95000',
            'tiers' => [],
        ])
        ->assertHasNoTableActionErrors();

    $item = PriceListItem::where('priceable_id', $product->id)->firstOrFail();
    expect($item->value)->toBe(95000);
});

it('hides fixed and amount_off on currency-agnostic lists', function (): void {
    $agnostic = PriceList::create(['name' => 'Any', 'code' => 'ANY-1', 'scope' => PriceListScope::All, 'currency' => null]);

    $modalHtml = Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $agnostic,
        'pageClass' => EditPriceList::class,
    ])
        ->mountTableAction(CreateAction::class)
        ->getMountedActionModalHtml();

    expect($modalHtml)
        ->toContain(AdjustmentType::PercentOff->label())
        ->not->toContain(AdjustmentType::Fixed->label())
        ->not->toContain(AdjustmentType::AmountOff->label());
});

it('shows tier validation errors and deleted label for orphaned priceables', function (): void {
    $list = PriceList::create(['name' => 'UK', 'code' => 'UK-2', 'scope' => PriceListScope::All, 'currency' => 'GBP']);
    $product = Product::factory()->create(['name' => 'Olive Oil']);

    // Create an orphaned item
    PriceListItem::create([
        'price_list_id' => $list->id,
        'priceable_type' => $product->getMorphClass(),
        'priceable_id' => 999999,
        'adjustment_type' => AdjustmentType::Fixed,
        'value' => 500,
    ]);

    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $list,
        'pageClass' => EditPriceList::class,
    ])
        ->assertSee('(deleted)')
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '9.00',
            'tiers' => [
                ['min_qty' => 1, 'adjustment_type' => AdjustmentType::PercentOff->value, 'value' => '10'],
            ],
        ])
        ->assertHasTableActionErrors(['tiers.0.min_qty']);
});

it('rejects excess precision, malformed commas, and unparseable values on item and tier inputs', function (): void {
    $gbpList = PriceList::create(['name' => 'UK', 'code' => 'UK-VAL', 'scope' => PriceListScope::All, 'currency' => 'GBP']);
    $vndList = PriceList::create(['name' => 'VN', 'code' => 'VN-VAL', 'scope' => PriceListScope::All, 'currency' => 'VND']);
    $product = Product::factory()->create(['name' => 'Olive Oil']);

    // 9.999 on GBP (exponent 2)
    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $gbpList,
        'pageClass' => EditPriceList::class,
    ])
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '9.999',
            'tiers' => [],
        ])
        ->assertHasTableActionErrors(['value']);

    // 9,50 on GBP
    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $gbpList,
        'pageClass' => EditPriceList::class,
    ])
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '9,50',
            'tiers' => [],
        ])
        ->assertHasTableActionErrors(['value']);

    // 1e3 on GBP
    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $gbpList,
        'pageClass' => EditPriceList::class,
    ])
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '1e3',
            'tiers' => [],
        ])
        ->assertHasTableActionErrors(['value']);

    // 12.345% in a tier
    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $gbpList,
        'pageClass' => EditPriceList::class,
    ])
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '9.50',
            'tiers' => [
                ['min_qty' => 10, 'adjustment_type' => AdjustmentType::PercentOff->value, 'value' => '12.345'],
            ],
        ])
        ->assertHasTableActionErrors(['tiers.0.value']);

    // 95000.5 on VND (exponent 0)
    Livewire::test(ItemsRelationManager::class, [
        'ownerRecord' => $vndList,
        'pageClass' => EditPriceList::class,
    ])
        ->callTableAction(CreateAction::class, data: [
            'priceable_type' => $product->getMorphClass(),
            'priceable_id' => $product->id,
            'adjustment_type' => AdjustmentType::Fixed->value,
            'value' => '95000.5',
            'tiers' => [],
        ])
        ->assertHasTableActionErrors(['value']);

    expect(PriceListItem::count())->toBe(0);
});
