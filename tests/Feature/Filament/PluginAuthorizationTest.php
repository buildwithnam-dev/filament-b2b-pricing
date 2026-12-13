<?php

declare(strict_types=1);

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Filament\B2BPricingPlugin;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages\ListCustomerGroups;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\ListPriceLists;
use BuildWithNam\B2BPricing\Filament\Support\EnumPresenter;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\User;

it('blocks every resource when authorizeUsing returns false', function (): void {
    $this->actingAs(User::create([
        'name' => 'Staff',
        'email' => 'staff@test.local',
        'password' => bcrypt('password'),
    ]));

    B2BPricingPlugin::get()->authorizeUsing(fn (): bool => false);

    expect(CustomerGroupResource::canAccess())->toBeFalse()
        ->and(PriceListResource::canAccess())->toBeFalse();

    $this->get(ListCustomerGroups::getUrl())->assertForbidden();
    $this->get(ListPriceLists::getUrl())->assertForbidden();

    // Reset authorization callback for subsequent tests
    B2BPricingPlugin::get()->authorizeUsing(null);
});

it('maps enum colors and options via EnumPresenter', function (): void {
    expect(EnumPresenter::options(PriceListScope::cases()))->toHaveKeys(['all', 'group', 'customer'])
        ->and(EnumPresenter::scopeColor(PriceListScope::Customer))->toBe('warning')
        ->and(EnumPresenter::adjustmentColor(AdjustmentType::PercentOff))->toBe('success')
        ->and(EnumPresenter::statusColor('active'))->toBe('success')
        ->and(EnumPresenter::statusColor('expired'))->toBe('warning');
});
