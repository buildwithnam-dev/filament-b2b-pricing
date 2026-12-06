<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Customer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Variant;
use Filament\Facades\Filament;

it('loads default config and boots the test panel', function (): void {
    expect(config('b2b-pricing.strategy'))->toBe('specificity')
        ->and(config('b2b-pricing.rounding'))->toBe('half_up')
        ->and(config('b2b-pricing.tables.price_lists'))->toBe('b2b_price_lists')
        ->and(Filament::getDefaultPanel()->getId())->toBe('admin');
});

it('can create fixture models via factories', function (): void {
    $product = Product::factory()->create(['price' => 1500]);
    $variant = Variant::factory()->create(['price' => 2500]);
    $customer = Customer::factory()->create();

    expect($product->price)->toBe(1500)
        ->and($variant->price)->toBe(2500)
        ->and($customer->email)->not->toBeEmpty();
});
