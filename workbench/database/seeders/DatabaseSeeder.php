<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use Illuminate\Database\Seeder;
use Workbench\App\Models\Customer;
use Workbench\App\Models\Product;
use Workbench\App\Models\User;
use Workbench\App\Models\Variant;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@demo.test'],
            [
                'name' => 'Demo Admin',
                'password' => bcrypt('password'),
            ],
        );

        // 3 Customer Groups: Retail (default), Wholesale, VIP
        $retail = CustomerGroup::create([
            'name' => 'Retail',
            'slug' => 'retail',
            'description' => 'Default group for standard buyers and guests.',
            'is_default' => true,
            'sort' => 1,
        ]);

        $wholesale = CustomerGroup::create([
            'name' => 'Wholesale',
            'slug' => 'wholesale',
            'description' => 'Trade buyers ordering in case packs with volume tiers.',
            'is_default' => false,
            'sort' => 2,
        ]);

        $vip = CustomerGroup::create([
            'name' => 'VIP',
            'slug' => 'vip',
            'description' => 'Strategic partners with negotiated contract pricing.',
            'is_default' => false,
            'sort' => 3,
        ]);

        // Customers
        $acme = Customer::create(['name' => 'Acme Foods Ltd', 'email' => 'purchasing@acmefoods.co.uk']);
        $bistro = Customer::create(['name' => 'Bistro Central', 'email' => 'orders@bistrocentral.co.uk']);
        $saigonMart = Customer::create(['name' => 'Saigon Gourmet Co', 'email' => 'supply@saigongourmet.vn']);
        $cornerShop = Customer::create(['name' => 'Corner Shop', 'email' => 'hello@cornershop.co.uk']);
        $nordicKitchen = Customer::create(['name' => 'Nordic Kitchen', 'email' => 'buyer@nordickitchen.co.uk']);

        $acme->assignToCustomerGroup($wholesale);
        $bistro->assignToCustomerGroup($wholesale);
        $saigonMart->assignToCustomerGroup($vip);
        $cornerShop->assignToCustomerGroup($retail);
        $nordicKitchen->assignToCustomerGroup($retail);

        // 20 Products across 2 priceable types (12 Products + 8 Variants)
        $oliveOil = Product::create(['name' => 'Olive Oil 5L', 'sku' => 'PRD-OIL-5L', 'price' => 1200]);
        $espresso = Product::create(['name' => 'Espresso Beans 1kg', 'sku' => 'PRD-ESP-1K', 'price' => 1850]);
        $seaSalt = Product::create(['name' => 'Sea Salt Flakes 2kg', 'sku' => 'PRD-SLT-2K', 'price' => 950]);
        $balsamic = Product::create(['name' => 'Aged Balsamic 1L', 'sku' => 'PRD-BAL-1L', 'price' => 2400]);
        $rice = Product::create(['name' => 'Jasmine Rice 10kg', 'sku' => 'PRD-RIC-10K', 'price' => 1600]);
        $chocolate = Product::create(['name' => 'Dark Chocolate 70% 1kg', 'sku' => 'PRD-CHC-1K', 'price' => 2200]);
        $almondFlour = Product::create(['name' => 'Almond Flour 5kg', 'sku' => 'PRD-ALM-5K', 'price' => 3400]);
        $honey = Product::create(['name' => 'Wildflower Honey 3L', 'sku' => 'PRD-HNY-3L', 'price' => 2900]);
        $greenTea = Product::create(['name' => 'Sencha Green Tea 500g', 'sku' => 'PRD-TEA-500', 'price' => 1450]);
        $pepper = Product::create(['name' => 'Black Peppercorns 1kg', 'sku' => 'PRD-PEP-1K', 'price' => 1350]);
        $coconutMilk = Product::create(['name' => 'Coconut Milk 24-pack', 'sku' => 'PRD-COC-24', 'price' => 2600]);
        $pasta = Product::create(['name' => 'Artisan Fusilli 5kg', 'sku' => 'PRD-PAS-5K', 'price' => 1100]);

        $oliveOilTin = Variant::create(['name' => 'Olive Oil 1L Tin', 'sku' => 'VAR-OIL-1L', 'price' => 450]);
        $oliveOilDrum = Variant::create(['name' => 'Olive Oil 20L Drum', 'sku' => 'VAR-OIL-20L', 'price' => 4200]);
        $espressoSmall = Variant::create(['name' => 'Espresso Beans 250g', 'sku' => 'VAR-ESP-250', 'price' => 550]);
        $espressoSack = Variant::create(['name' => 'Espresso Beans 5kg Sack', 'sku' => 'VAR-ESP-5K', 'price' => 8400]);
        $riceSack = Variant::create(['name' => 'Jasmine Rice 25kg Sack', 'sku' => 'VAR-RIC-25K', 'price' => 3600]);
        $teaCaddy = Variant::create(['name' => 'Sencha Green Tea 2kg Caddy', 'sku' => 'VAR-TEA-2K', 'price' => 5200]);
        $honeyJar = Variant::create(['name' => 'Wildflower Honey 500g Jar', 'sku' => 'VAR-HNY-500', 'price' => 650]);
        $chocolateBlock = Variant::create(['name' => 'Dark Chocolate 5kg Block', 'sku' => 'VAR-CHC-5K', 'price' => 9800]);

        // 1. All-scope GBP list
        $summerAll = PriceList::create([
            'name' => 'Summer Trade Promo',
            'code' => 'SUMMER-ALL',
            'scope' => PriceListScope::All,
            'currency' => 'GBP',
            'priority' => 0,
            'is_active' => true,
            'description' => 'Site-wide 5% trade discount on staple pantry items.',
        ]);

        foreach ([$oliveOil, $seaSalt, $pasta, $oliveOilTin] as $item) {
            PriceListItem::create([
                'price_list_id' => $summerAll->id,
                'priceable_type' => $item->getMorphClass(),
                'priceable_id' => $item->id,
                'adjustment_type' => AdjustmentType::PercentOff,
                'value' => 500,
            ]);
        }

        // 2. Group-scope Wholesale GBP list with tiers + MOQ/step
        $wholesaleList = PriceList::create([
            'name' => 'Wholesale 2027',
            'code' => 'WHOLESALE-2027',
            'scope' => PriceListScope::Group,
            'customer_group_id' => $wholesale->id,
            'currency' => 'GBP',
            'priority' => 10,
            'is_active' => true,
            'description' => 'Standard wholesale pricing with case-pack MOQ and volume tiers.',
        ]);

        $oliveItem = PriceListItem::create([
            'price_list_id' => $wholesaleList->id,
            'priceable_type' => $oliveOil->getMorphClass(),
            'priceable_id' => $oliveOil->id,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 500,
            'min_qty' => 12,
            'qty_step' => 12,
        ]);
        $oliveItem->tiers()->createMany([
            ['min_qty' => 10, 'adjustment_type' => AdjustmentType::PercentOff, 'value' => 1000],
            ['min_qty' => 50, 'adjustment_type' => AdjustmentType::PercentOff, 'value' => 1500],
            ['min_qty' => 100, 'adjustment_type' => AdjustmentType::PercentOff, 'value' => 2000],
        ]);

        $espressoItem = PriceListItem::create([
            'price_list_id' => $wholesaleList->id,
            'priceable_type' => $espresso->getMorphClass(),
            'priceable_id' => $espresso->id,
            'adjustment_type' => AdjustmentType::AmountOff,
            'value' => 200,
            'min_qty' => 6,
            'qty_step' => 6,
        ]);
        $espressoItem->tiers()->createMany([
            ['min_qty' => 24, 'adjustment_type' => AdjustmentType::Fixed, 'value' => 1450],
            ['min_qty' => 60, 'adjustment_type' => AdjustmentType::Fixed, 'value' => 1320],
        ]);

        PriceListItem::create([
            'price_list_id' => $wholesaleList->id,
            'priceable_type' => $oliveOilDrum->getMorphClass(),
            'priceable_id' => $oliveOilDrum->id,
            'adjustment_type' => AdjustmentType::Fixed,
            'value' => 3600,
            'min_qty' => 2,
            'qty_step' => 1,
        ]);

        // 3. Group-scope VIP GBP list
        $vipGbp = PriceList::create([
            'name' => 'VIP Contract GBP',
            'code' => 'VIP-GBP',
            'scope' => PriceListScope::Group,
            'customer_group_id' => $vip->id,
            'currency' => 'GBP',
            'priority' => 20,
            'is_active' => true,
        ]);

        foreach ([$balsamic, $almondFlour, $chocolateBlock] as $item) {
            PriceListItem::create([
                'price_list_id' => $vipGbp->id,
                'priceable_type' => $item->getMorphClass(),
                'priceable_id' => $item->id,
                'adjustment_type' => AdjustmentType::PercentOff,
                'value' => 2000,
            ]);
        }

        // 4. Group-scope VIP VND list (zero-exponent currency)
        $vipVnd = PriceList::create([
            'name' => 'VIP Vietnam VND',
            'code' => 'VIP-VND',
            'scope' => PriceListScope::Group,
            'customer_group_id' => $vip->id,
            'currency' => 'VND',
            'priority' => 20,
            'is_active' => true,
            'description' => 'Fixed VND pricing for Vietnam VIP distributors.',
        ]);

        $vndOlive = PriceListItem::create([
            'price_list_id' => $vipVnd->id,
            'priceable_type' => $oliveOil->getMorphClass(),
            'priceable_id' => $oliveOil->id,
            'adjustment_type' => AdjustmentType::Fixed,
            'value' => 320000,
            'min_qty' => 10,
        ]);
        $vndOlive->tiers()->create([
            'min_qty' => 50,
            'adjustment_type' => AdjustmentType::Fixed,
            'value' => 295000,
        ]);

        PriceListItem::create([
            'price_list_id' => $vipVnd->id,
            'priceable_type' => $riceSack->getMorphClass(),
            'priceable_id' => $riceSack->id,
            'adjustment_type' => AdjustmentType::Fixed,
            'value' => 950000,
        ]);

        // 5. Customer-scope list for Acme Foods Ltd
        $acmeList = PriceList::create([
            'name' => 'Acme Foods Contract',
            'code' => 'ACME-2027',
            'scope' => PriceListScope::Customer,
            'customer_type' => $acme->getMorphClass(),
            'customer_id' => $acme->id,
            'currency' => 'GBP',
            'priority' => 50,
            'is_active' => true,
        ]);

        PriceListItem::create([
            'price_list_id' => $acmeList->id,
            'priceable_type' => $espressoSack->getMorphClass(),
            'priceable_id' => $espressoSack->id,
            'adjustment_type' => AdjustmentType::Fixed,
            'value' => 6900,
            'min_qty' => 4,
            'qty_step' => 2,
        ]);

        // 6. Currency-agnostic list (percent_off only)
        $globalAgnostic = PriceList::create([
            'name' => 'Global Loyalty 5%',
            'code' => 'GLOBAL-5PCT',
            'scope' => PriceListScope::All,
            'currency' => null,
            'priority' => 0,
            'is_active' => true,
        ]);

        PriceListItem::create([
            'price_list_id' => $globalAgnostic->id,
            'priceable_type' => $greenTea->getMorphClass(),
            'priceable_id' => $greenTea->id,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 500,
        ]);

        // 7. Scheduled list
        $scheduled = PriceList::create([
            'name' => 'Q3 Launch Promo',
            'code' => 'LAUNCH-Q3',
            'scope' => PriceListScope::Group,
            'customer_group_id' => $wholesale->id,
            'currency' => 'GBP',
            'priority' => 30,
            'starts_at' => now()->addDays(14),
            'ends_at' => now()->addDays(45),
            'is_active' => true,
        ]);

        PriceListItem::create([
            'price_list_id' => $scheduled->id,
            'priceable_type' => $honey->getMorphClass(),
            'priceable_id' => $honey->id,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 1250,
        ]);

        // 8. Expired list
        $expired = PriceList::create([
            'name' => 'Spring Clearance',
            'code' => 'SPRING-CLR',
            'scope' => PriceListScope::All,
            'currency' => 'GBP',
            'priority' => 5,
            'starts_at' => now()->subDays(60),
            'ends_at' => now()->subDays(10),
            'is_active' => true,
        ]);

        PriceListItem::create([
            'price_list_id' => $expired->id,
            'priceable_type' => $coconutMilk->getMorphClass(),
            'priceable_id' => $coconutMilk->id,
            'adjustment_type' => AdjustmentType::PercentOff,
            'value' => 2500,
        ]);
    }
}
