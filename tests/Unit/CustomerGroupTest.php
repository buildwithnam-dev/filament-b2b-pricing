<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use Illuminate\Validation\ValidationException;

it('auto-generates unique slugs when multiple groups share the same name', function (): void {
    $first = CustomerGroup::create(['name' => 'Wholesale']);
    $second = CustomerGroup::create(['name' => 'Wholesale']);
    $third = CustomerGroup::create(['name' => 'Wholesale']);

    expect($first->slug)->toBe('wholesale')
        ->and($second->slug)->toBe('wholesale-2')
        ->and($third->slug)->toBe('wholesale-3');
});

it('un-sets the previous default group when a new default is saved', function (): void {
    $first = CustomerGroup::create(['name' => 'Retail', 'is_default' => true]);
    $second = CustomerGroup::create(['name' => 'Wholesale', 'is_default' => true]);

    expect($first->fresh()->is_default)->toBeFalse()
        ->and($second->fresh()->is_default)->toBeTrue();
});

it('blocks deleting a customer group that has active or soft-deleted price lists', function (): void {
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $list = PriceList::create([
        'name' => 'Wholesale 2027',
        'code' => 'WS-2027',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
    ]);

    expect(fn () => $group->delete())->toThrow(ValidationException::class);

    $list->delete();

    expect(fn () => $group->delete())->toThrow(ValidationException::class);

    $list->forceDelete();
    expect($group->delete())->toBeTrue();
});
