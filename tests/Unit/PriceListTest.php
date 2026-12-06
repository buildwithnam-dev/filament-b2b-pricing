<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Customer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use Illuminate\Validation\ValidationException;

it('normalizes currency to uppercase on save', function (): void {
    $list = PriceList::create([
        'name' => 'UK All',
        'code' => 'UK-ALL',
        'scope' => PriceListScope::All,
        'currency' => 'gbp',
    ]);

    expect($list->currency)->toBe('GBP');
});

it('rejects invalid scope and target combinations', function (): void {
    $group = CustomerGroup::create(['name' => 'Wholesale']);
    $customer = Customer::factory()->create();

    expect(fn () => PriceList::create([
        'name' => 'Missing group',
        'code' => 'ERR-1',
        'scope' => PriceListScope::Group,
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'Group with customer',
        'code' => 'ERR-2',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
        'customer_type' => $customer->getMorphClass(),
        'customer_id' => $customer->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'Missing customer',
        'code' => 'ERR-3',
        'scope' => PriceListScope::Customer,
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'All with group',
        'code' => 'ERR-4',
        'scope' => PriceListScope::All,
        'customer_group_id' => $group->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'Missing scope',
        'code' => 'ERR-5',
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'All with half customer type',
        'code' => 'ERR-6',
        'scope' => PriceListScope::All,
        'customer_type' => $customer->getMorphClass(),
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'Group with half customer id',
        'code' => 'ERR-7',
        'scope' => PriceListScope::Group,
        'customer_group_id' => $group->id,
        'customer_id' => $customer->id,
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'Customer with half customer type',
        'code' => 'ERR-8',
        'scope' => PriceListScope::Customer,
        'customer_type' => $customer->getMorphClass(),
    ]))->toThrow(ValidationException::class);
});

it('rejects ends_at before or equal to starts_at', function (): void {
    $now = now();

    expect(fn () => PriceList::create([
        'name' => 'Bad dates',
        'code' => 'BAD-DATE',
        'scope' => PriceListScope::All,
        'starts_at' => $now,
        'ends_at' => $now->copy()->subMinute(),
    ]))->toThrow(ValidationException::class);

    expect(fn () => PriceList::create([
        'name' => 'Equal dates',
        'code' => 'EQ-DATE',
        'scope' => PriceListScope::All,
        'starts_at' => $now,
        'ends_at' => $now,
    ]))->toThrow(ValidationException::class);
});

it('prevents changing currency to null when currency-bound items or tiers exist', function (): void {
    $product = Product::factory()->create();
    $list = PriceList::create([
        'name' => 'GBP List',
        'code' => 'GBP-LIST',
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

    expect(fn () => $list->update(['currency' => null]))
        ->toThrow(ValidationException::class);

    $item->update(['adjustment_type' => AdjustmentType::PercentOff, 'value' => 1000]);
    $item->tiers()->create([
        'min_qty' => 10,
        'adjustment_type' => AdjustmentType::AmountOff,
        'value' => 100,
    ]);

    expect(fn () => $list->update(['currency' => null]))
        ->toThrow(ValidationException::class);

    $item->tiers()->delete();
    $list->update(['currency' => null]);

    expect($list->fresh()->currency)->toBeNull();
});

it('filters by active, validAt, and forCurrency scopes and computes status', function (): void {
    $now = now();

    $active = PriceList::create(['name' => 'Active', 'code' => 'ACT', 'scope' => PriceListScope::All, 'currency' => 'GBP', 'starts_at' => $now->copy()->subDay(), 'ends_at' => $now->copy()->addDay()]);
    $scheduled = PriceList::create(['name' => 'Scheduled', 'code' => 'SCH', 'scope' => PriceListScope::All, 'currency' => null, 'starts_at' => $now->copy()->addDay()]);
    $expired = PriceList::create(['name' => 'Expired', 'code' => 'EXP', 'scope' => PriceListScope::All, 'currency' => 'USD', 'ends_at' => $now->copy()->subMinute()]);
    $inactive = PriceList::create(['name' => 'Inactive', 'code' => 'INA', 'scope' => PriceListScope::All, 'is_active' => false]);

    expect($active->status)->toBe('active')
        ->and($scheduled->status)->toBe('scheduled')
        ->and($expired->status)->toBe('expired')
        ->and($inactive->status)->toBe('inactive')
        ->and(PriceList::active()->validAt($now)->pluck('code')->all())->toBe(['ACT'])
        ->and(PriceList::forCurrency('GBP')->pluck('code')->all())->toEqualCanonicalizing(['ACT', 'SCH', 'INA'])
        ->and(PriceList::forCurrency(null)->pluck('code')->all())->toEqualCanonicalizing(['SCH', 'INA']);
});

it('frees code on soft delete and restores suffix only when safe', function (): void {
    $list = PriceList::create(['name' => 'Promo', 'code' => 'PROMO-2027', 'scope' => PriceListScope::All]);
    $list->delete();

    expect($list->fresh()->code)->toBe("PROMO-2027__deleted_{$list->id}");

    // Reuse original code while deleted
    $replacement = PriceList::create(['name' => 'Promo New', 'code' => 'PROMO-2027', 'scope' => PriceListScope::All]);

    // Restoring original list keeps suffix because PROMO-2027 is taken
    $list->restore();
    expect($list->fresh()->code)->toBe("PROMO-2027__deleted_{$list->id}");

    // Delete again, remove replacement, and restore -> suffix is stripped
    $list->delete();
    $replacement->forceDelete();
    $list->restore();

    expect($list->fresh()->code)->toBe('PROMO-2027');
});

it('truncates long multibyte codes safely using mb_strlen and mb_substr', function (): void {
    $multibyteCode = str_repeat('Đ', 55);
    $list = PriceList::create(['name' => 'Multibyte', 'code' => $multibyteCode, 'scope' => PriceListScope::All]);

    $list->delete();
    $deletedCode = $list->fresh()->code;

    expect(mb_check_encoding($deletedCode, 'UTF-8'))->toBeTrue()
        ->and(mb_strlen($deletedCode, 'UTF-8'))->toBe(60)
        ->and($deletedCode)->toEndWith("__deleted_{$list->id}");

    $list->restore();

    expect($list->fresh()->code)->toBe($deletedCode);
});

it('truncates long codes on soft delete to fit 60 characters and keeps suffix on restore', function (): void {
    $longCode = str_repeat('A', 58);
    $list = PriceList::create(['name' => 'Long', 'code' => $longCode, 'scope' => PriceListScope::All]);

    $list->delete();

    expect(strlen($list->fresh()->code))->toBe(60)
        ->and($list->fresh()->code)->toEndWith("__deleted_{$list->id}");

    $list->restore();

    expect(strlen($list->fresh()->code))->toBe(60);
});
