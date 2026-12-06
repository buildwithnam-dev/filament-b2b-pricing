<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use Illuminate\Validation\ValidationException;

it('auto-generates slug from name when empty', function (): void {
    $group = CustomerGroup::create(['name' => 'VIP Wholesale']);

    expect($group->slug)->toBe('vip-wholesale');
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
