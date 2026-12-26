# Filament B2B Pricing

[![Latest Version on Packagist](https://img.shields.io/packagist/v/buildwithnam/filament-b2b-pricing.svg?style=flat-square)](https://packagist.org/packages/buildwithnam/filament-b2b-pricing)
[![Tests](https://img.shields.io/github/actions/workflow/status/buildwithnam-dev/filament-b2b-pricing/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/buildwithnam-dev/filament-b2b-pricing/actions/workflows/tests.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/buildwithnam/filament-b2b-pricing.svg?style=flat-square)](https://packagist.org/packages/buildwithnam/filament-b2b-pricing)
[![License](https://img.shields.io/packagist/l/buildwithnam/filament-b2b-pricing.svg?style=flat-square)](https://github.com/buildwithnam-dev/filament-b2b-pricing/blob/main/LICENSE.md)

Model-agnostic B2B pricing for Laravel and Filament v5: customer groups, scoped price lists, quantity tier pricing, minimum order quantities (MOQ) and case-pack steps, and a deterministic resolver that explains every calculated price without touching your host product or customer tables.

## Why this package?

- **No vendor lock-in.** Your product and customer tables stay yours. Implement two small contracts on the models you already have; the package never owns or migrates them.
- **Cheaper and more flexible than a hosted B2B platform.** Shopify B2B is tied to Shopify's catalog and plan pricing. This runs inside your own Laravel app, with your data, at no per-month cost.
- **Faster and safer than building it yourself.** Customer groups, price lists, quantity tiers, MOQ, case-pack steps, currency rules and rounding are already solved, tested and integer-only (no float bugs in money).
- **Every price is explainable.** Support and sales can open the Preview Price modal and see exactly why a customer pays what they pay.

## Live Demo

**[b2b-pricing.buildwithnam.dev](https://b2b-pricing.buildwithnam.dev)**: sign in with `admin@demo.test` / `password` (pre-filled on the login page).

The demo runs the package from this repository with the workbench seed data. Feel free to create, edit and delete; the data resets every hour.

## Screenshots

![Price lists with scope, currency, priority and active status](https://raw.githubusercontent.com/buildwithnam-dev/filament-b2b-pricing/main/art/price-lists-index.png)

![Price list item with MOQ, case-pack step and quantity tiers](https://raw.githubusercontent.com/buildwithnam-dev/filament-b2b-pricing/main/art/price-list-edit-tiers.png)

![Preview price modal: pick a customer, product and quantity, then see the price and how it was resolved](https://raw.githubusercontent.com/buildwithnam-dev/filament-b2b-pricing/main/art/preview-price.gif)

![Customer group with its members](https://raw.githubusercontent.com/buildwithnam-dev/filament-b2b-pricing/main/art/customer-group-members.png)

See [docs/SCREENSHOTS.md](https://github.com/buildwithnam-dev/filament-b2b-pricing/blob/main/docs/SCREENSHOTS.md) for what each screenshot shows, and [docs/ARCHITECTURE.md](https://github.com/buildwithnam-dev/filament-b2b-pricing/blob/main/docs/ARCHITECTURE.md) for how prices are resolved.

## Requirements

| Dependency | Version |
| --- | --- |
| PHP | 8.3+ |
| Laravel | 12.x, 13.x |
| Filament | 5.x |
| Database | MySQL 8+, PostgreSQL 14+, SQLite |

## Installation

1. Install the package via Composer:

```bash
composer require buildwithnam/filament-b2b-pricing
```

2. Run the install command to publish `config/b2b-pricing.php` and the migrations:

```bash
php artisan b2b-pricing:install
```

If you use UUID or ULID primary keys on your customer or product models, set `'morph_key_type' => 'uuid'` (or `'ulid'`) in `config/b2b-pricing.php` before running migrations.

3. Implement `Priceable` on your product/variant models and `B2BCustomer` on your customer model (see [Contracts](#contracts)), then register them in `config/b2b-pricing.php`:

```php
'customers' => [
    App\Models\Customer::class => [
        'label' => 'Customer',
        'title_attribute' => 'name',
        'search' => ['name', 'email'],
    ],
],

'priceables' => [
    App\Models\Product::class => [
        'label' => 'Product',
        'title_attribute' => 'name',
        'search' => ['name', 'sku'],
    ],
],
```

4. Register `B2BPricingPlugin` in your Filament `PanelProvider`:

```php
use BuildWithNam\B2BPricing\Filament\B2BPricingPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(
            B2BPricingPlugin::make()
                ->navigationGroup('B2B Pricing')
                ->navigationSort(50)
        );
}
```

## Contracts

All monetary values are integers in minor units (cents, pence, dong). Never return floats from `getB2BBasePrice()`.

```php
use BuildWithNam\B2BPricing\Concerns\InteractsWithB2BPricing;
use BuildWithNam\B2BPricing\Contracts\Priceable;
use Illuminate\Database\Eloquent\Model;

class Product extends Model implements Priceable
{
    use InteractsWithB2BPricing;

    public function getB2BBasePrice(?string $currency = null): int
    {
        return (int) $this->price;
    }

    public function getB2BLabel(): string
    {
        return $this->name;
    }
}
```

```php
use BuildWithNam\B2BPricing\Concerns\HasB2BPricing;
use BuildWithNam\B2BPricing\Contracts\B2BCustomer;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model implements B2BCustomer
{
    use HasB2BPricing;

    public function getB2BCustomerLabel(): string
    {
        return $this->name;
    }
}
```

## Resolving Prices

### Single product

```php
use BuildWithNam\B2BPricing\Facades\B2BPrice;

$result = B2BPrice::for($customer) // Model|null (null = guest)
    ->product($product)
    ->qty(50)
    ->at(now())
    ->currency('GBP')
    ->get();

$unitPrice = $result->unitPrice; // int in minor units
$lineTotal = $result->lineTotal; // int in minor units

if (! $result->isOrderable()) {
    // $result->violations: list<QuantityViolation>
    $nextValid = $result->nextValidQuantity();
}

// Human-readable resolution trace:
$lines = $result->explain();
```

You can also call the shortcut directly on any `Priceable` using `InteractsWithB2BPricing`:

```php
$result = $product->b2bPrice($customer, qty: 50, currency: 'GBP');
```

### Bulk resolution (`many()`)

Use `many()` to resolve carts or product listings in a constant number of queries without N+1:

```php
$results = B2BPrice::for($customer)
    ->currency('GBP')
    ->many([
        [$productA, 10],
        [$productB, 1],
    ]); // Collection<int, PriceResult> in input order
```

Note on base prices: `many()` batches all package queries, but `getB2BBasePrice()` is implemented by your host models. If `getB2BBasePrice()` reads from a relationship (for example a prices table), eager-load that relationship on your models before passing them to `many()`.

## Rounding & Money Rules

- All amounts are stored and calculated as integer minor units; percentages are stored as integer basis points (`1500` = `15.00%`). No floats are used in pricing math.
- Percentage rounding is configured via `config('b2b-pricing.rounding')`: `half_up` (default), `half_even`, `up`, or `down`.
- Rounding applies to the resulting unit price (never negative, clamped to `0`).

## Currency Rules

- Price lists can target an ISO-4217 currency (`'GBP'`, `'USD'`, `'VND'`, etc.) or `null` (currency-agnostic, matching any requested currency).
- A currency-agnostic price list (`currency = null`) only allows `percent_off` adjustments on its items and tiers. `fixed` and `amount_off` values are currency-bound and are rejected on currency-agnostic lists.
- Within the same scope (`customer`, `group`, `all`), a currency-specific list beats a currency-agnostic list before `priority` is compared.

## Authorization

Resources respect Laravel model policies if registered for the package models. When no policy exists, `B2BPricingPlugin::authorizeUsing()` is checked. If neither is configured, **all authenticated panel users are allowed to view and edit B2B pricing**. Restrict access in production:

```php
B2BPricingPlugin::make()
    ->authorizeUsing(fn ($user): bool => (bool) $user?->is_admin)
```

## Morph Map Advice

Define `Relation::enforceMorphMap()` in your `AppServiceProvider` so polymorphic `customer_type` and `priceable_type` values stored in B2B pricing tables remain valid if you rename or move model classes later:

```php
use Illuminate\Database\Eloquent\Relations\Relation;

Relation::enforceMorphMap([
    'customer' => App\Models\Customer::class,
    'product' => App\Models\Product::class,
]);
```

## Testing & Workbench

```bash
composer test      # Pest test suite
composer lint      # Laravel Pint
composer analyse   # Larastan level 8
composer serve     # Boot seeded Testbench Filament workbench
```

## Roadmap (coming in v1.0)

- `lowest_price` resolution strategy (preferring orderable candidates) and custom `ResolutionStrategy` classes
- Optional version-key header caching with model observers and `B2BPrice::flushCache()`
- Automatic cleanup listeners on host model deletion (`HasB2BPricing` / `InteractsWithB2BPricing`)
- Bulk "Add many products" and "Duplicate price list" Filament actions
- Host resource helpers (`CustomerGroupSelect`, `CustomerPriceListsRelationManager`, `PriceableItemsRelationManager`)
- `b2b-pricing:check` diagnostic command and boot-time config validation

## Changelog & License

- See [CHANGELOG.md](https://github.com/buildwithnam-dev/filament-b2b-pricing/blob/main/CHANGELOG.md) for release history.
- Released under the MIT License. See [LICENSE.md](https://github.com/buildwithnam-dev/filament-b2b-pricing/blob/main/LICENSE.md).

---

Need custom B2B / wholesale development? [Get in touch](https://buildwithnam.dev).
