# Filament B2B Pricing — Specification (v1.0)

> Package: `buildwithnam/filament-b2b-pricing` (Packagist vendor `buildwithnam` — confirm it is free on Packagist before the first tag)
> Repository: `github.com/buildwithnam-dev/filament-b2b-pricing` (the GitHub account name differs from the Composer vendor on purpose)
> Homepage: `https://buildwithnam.dev`
> Namespace: `BuildWithNam\B2BPricing`
> License: MIT
> Status: draft for implementation

---

## 1. Purpose

A Laravel + Filament v5 plugin that adds **B2B pricing** to any existing app:

- customer groups (Retail, Wholesale, VIP…)
- price lists assigned to a group, a single customer, or everyone
- quantity tier pricing (1–9 → X, 10–99 → Y, 100+ → Z)
- minimum order quantity (MOQ) and quantity step (case packs)
- one resolver that answers: _"what does this customer pay for N units of this product right now, and why?"_

### Main selling point

**Model-agnostic.** The package never owns the product or customer tables. Any Eloquent model that implements a small contract can be priced, and any Eloquent model can be a customer. Works with a hand-rolled app, Lunar, or anything else.

### Non-goals for v1 (Pro / later)

- Cart, checkout, orders, invoices
- CSV/Excel import-export of price lists
- Quotes / RFQ
- Credit limits, payment terms
- Account approval workflow
- Multi-currency conversion (v1 only _filters_ by currency; it never converts)
- Lunar adapter
- Tax calculation (prices are whatever the host's base prices are — net or gross is the host's choice)

---

## 2. Requirements

|          | Version                                  |
| -------- | ---------------------------------------- |
| PHP      | 8.3+                                     |
| Laravel  | 12.x, 13.x                               |
| Filament | 5.x                                      |
| DB       | MySQL 8+, PostgreSQL 14+, SQLite (tests) |

Runtime dependencies: `filament/filament` and `spatie/laravel-package-tools`. Nothing else.

Domain code (`src/Pricing`, `src/Models`, `src/Enums`, `src/Contracts`, `src/Concerns`, `src/Support`) must not import anything from `Filament\`, directly or through interfaces it implements. Filament stays a Composer requirement of the package, but all Filament code lives under `src/Filament` so the domain layer could be extracted into a standalone package later without changes.
Dev: `orchestra/testbench`, `pestphp/pest`, `pestphp/pest-plugin-laravel`, `pestphp/pest-plugin-livewire`, `larastan/larastan`, `laravel/pint`.

---

## 3. Money rules (important)

- **All amounts are integers in minor units** (cents/pence/đồng). No floats anywhere in pricing math.
- Percentages are stored as **basis points** (integer): `1250` = 12.50%.
- Rounding of percentage results uses `config('b2b-pricing.rounding')`: `half_up` (default), `half_even`, `up`, `down`. Rounding applies to the **resulting unit price** (conceptually `round(base * (10000 - value) / 10000, mode)`), so `up` always rounds the unit price up and `down` always rounds it down.
  - Implementation must stay in integers: compute `numerator = base * (10000 - value)`, then `intdiv(numerator, 10000)` and the remainder, and apply the mode to the remainder. PHP's `round()` returns a float and must not be used.
- Amounts entered by humans (Filament inputs) are parsed **as strings** into minor units using the exponent of the relevant currency (see 6.5). Never via `(float)` or `floatval`.
- A resolved unit price is **never negative** (clamped to 0).
- Currency is an ISO-4217 code string (`'GBP'`, `'USD'`, `'VND'`), normalized to uppercase on save and in `PriceQuery`, or `null` meaning "any / currency-agnostic".
- **A currency-agnostic price list (currency `null`) may only contain `percent_off` adjustments** (on items and tiers). `fixed` and `amount_off` values are amounts in a specific currency and would be meaningless — or off by a factor of 100 — when applied to another currency (e.g. GBP exponent 2 vs VND exponent 0). Enforced in the item/tier `saving` hooks, in the Filament form, and when changing a list's currency to `null` while it still has `fixed`/`amount_off` rows.

---

## 4. Contracts the host app implements

### 4.1 Priceable (products, variants, SKUs…)

```php
namespace BuildWithNam\B2BPricing\Contracts;

interface Priceable
{
    /** Base (list) price in minor units for the given currency. */
    public function getB2BBasePrice(?string $currency = null): int;

    /** Human label shown in Filament selects and explain output. */
    public function getB2BLabel(): string;
}
```

Trait `BuildWithNam\B2BPricing\Concerns\InteractsWithB2BPricing` (for priceables) provides:

- `priceListItems(): MorphMany`
- `b2bPrice(?Model $customer = null, int $qty = 1, ?string $currency = null): PriceResult` (shortcut to the resolver)
- A `deleted` model listener that deletes the priceable's price list items (and, via cascade, their tiers). If the host model uses `SoftDeletes`, this runs only on force delete.

### 4.2 Customer

```php
interface B2BCustomer
{
    public function getB2BCustomerLabel(): string;
}
```

Trait `BuildWithNam\B2BPricing\Concerns\HasB2BPricing` provides:

- `customerGroupMembership(): MorphOne` → `CustomerGroupMember`
- `customerGroup(): ?CustomerGroup` (accessor through membership)
- `assignToCustomerGroup(CustomerGroup|int|null $group): void` (null = remove)
- `priceLists(): MorphMany` (customer-scoped price lists)
- A `deleted` model listener that removes the customer's group membership and soft-deletes their customer-scoped price lists. If the host model uses `SoftDeletes`, this runs only on force delete.

Because the package never adds foreign keys to host tables, rows can still be orphaned when the host deletes without firing model events (query-builder deletes, raw SQL, or models not using the traits). Orphans never affect resolution (they cannot match a live customer or priceable), Filament shows them with a "(deleted)" label, and `b2b-pricing:check` reports their count (see 9).

### 4.3 Registration in config

Filament selects need to know which models exist:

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

At boot the service provider validates every registered class implements the right contract and throws a clear `InvalidConfigurationException` if not (only when `app()->runningUnitTests()` or `config('app.debug')` — skip in production for speed).

Polymorphic types should use the host's morph map if one exists. Document that users **should** define `Relation::enforceMorphMap()` so stored types survive class renames.

Set `morph_key_type` (`'int'`, `'uuid'`, or `'ulid'`) in `config/b2b-pricing.php` **before** running migrations so polymorphic columns match your host models' primary key type.

---

## 5. Data model

All table names configurable via `config('b2b-pricing.tables.*')`. Defaults below.

### 5.1 `b2b_customer_groups`

| column      | type               | notes                                                     |
| ----------- | ------------------ | --------------------------------------------------------- |
| id          | bigint pk          |                                                           |
| name        | string(120)        |                                                           |
| slug        | string(120) unique | auto from name if empty                                   |
| description | text null          |                                                           |
| is_default  | bool default false | at most one true; applied to customers with no membership |
| sort        | int default 0      |                                                           |
| timestamps  |                    |                                                           |

### 5.2 `b2b_customer_group_members`

| column                     | type                        | notes |
| -------------------------- | --------------------------- | ----- |
| id                         | bigint pk                   |       |
| customer_group_id          | fk → groups, cascade delete |       |
| customer_type, customer_id | morphs                      |       |
| timestamps                 |                             |       |

Unique index `(customer_type, customer_id)` → **one group per customer in v1.**

### 5.3 `b2b_price_lists`

| column                     | type                    | notes                                             |
| -------------------------- | ----------------------- | ------------------------------------------------- |
| id                         | bigint pk               |                                                   |
| name                       | string(150)             |                                                   |
| code                       | string(60) unique       | e.g. `WHOLESALE-2027`                             |
| scope                      | string(20)              | enum `PriceListScope`: `all`, `group`, `customer` |
| customer_group_id          | fk null, null on delete | required when scope=group                         |
| customer_type, customer_id | nullable morphs         | required when scope=customer                      |
| currency                   | char(3) null            | null = matches any currency                       |
| priority                   | int default 0           | higher wins within the same scope                 |
| starts_at                  | timestamp null          | null = no start bound                             |
| ends_at                    | timestamp null          | null = no end bound                               |
| is_active                  | bool default true       |                                                   |
| description                | text null               |                                                   |
| timestamps, softDeletes    |                         |                                                   |

Indexes: `(scope, is_active)`, `customer_group_id`, `(customer_type, customer_id)`.

Model-level validation (in a `saving` hook **and** in the Filament form):

- scope=group ⇒ `customer_group_id` set, customer null
- scope=customer ⇒ customer set, group null
- scope=all ⇒ both null
- `ends_at` > `starts_at` when both set
- On soft-delete (`deleting` hook when not force-deleting), suffix `code` with `__deleted_{id}` so the DB `unique` index on `code` still allows reusing codes after deletion across MySQL, PostgreSQL, and SQLite. If the result would exceed 60 chars, the original part is truncated (the suffix is always kept intact).
- On restore (`restoring` hook): if the code ends with `__deleted_{id}`, the original was not truncated, and the original code is not taken by another list, strip the suffix. Otherwise keep the suffixed code and let the admin rename it; restore never fails because of the code.
- `currency` cannot be set to `null` while the list has `fixed`/`amount_off` items or tiers (see 3).

### 5.4 `b2b_price_list_items`

| column                       | type               | notes                                                          |
| ---------------------------- | ------------------ | -------------------------------------------------------------- |
| id                           | bigint pk          |                                                                |
| price_list_id                | fk, cascade delete |                                                                |
| priceable_type, priceable_id | morphs             |                                                                |
| adjustment_type              | string(20)         | enum `AdjustmentType`: `fixed`, `percent_off`, `amount_off`    |
| value                        | bigint             | minor units for fixed/amount_off; basis points for percent_off |
| min_qty                      | int unsigned null  | MOQ; null = 1                                                  |
| qty_step                     | int unsigned null  | null = 1                                                       |
| timestamps                   |                    |                                                                |

Unique `(price_list_id, priceable_type, priceable_id)`.
Validation (enforced in model `saving` hook **and** Filament form): `percent_off` value 0–10000; `fixed`/`amount_off` value ≥ 0; `min_qty` ≥ 1; `qty_step` ≥ 1; `fixed`/`amount_off` rejected when the parent list's currency is `null` (see 3).

### 5.5 `b2b_price_list_item_tiers`

| column             | type               | notes                                     |
| ------------------ | ------------------ | ----------------------------------------- |
| id                 | bigint pk          |                                           |
| price_list_item_id | fk, cascade delete |                                           |
| min_qty            | int unsigned       | ≥ 2 (qty 1 is covered by the item itself) |
| adjustment_type    | string(20)         | same enum                                 |
| value              | bigint             | same rules                                |
| timestamps         |                    |                                           |

Unique `(price_list_item_id, min_qty)`.
Validation (enforced in model `saving` hook **and** Filament form): `min_qty` ≥ 2; `percent_off` value 0–10000; `fixed`/`amount_off` value ≥ 0; `fixed`/`amount_off` rejected when the list's currency is `null` (see 3). Tier `min_qty` is independent of item `min_qty` (quantity rules are still checked against the item's `min_qty` and `qty_step`).

A tier **replaces** the item's own adjustment; adjustments are never stacked. A tier may use a different `adjustment_type` from its item.

### 5.6 Enums (PHP backed enums in `src/Enums`)

- `PriceListScope`: `All = 'all'`, `Group = 'group'`, `Customer = 'customer'`. Method `rank(): int` → customer 3, group 2, all 1.
- `AdjustmentType`: `Fixed`, `PercentOff`, `AmountOff`. Method `apply(int $base, int $value, RoundingMode $mode): int`. Method `isCurrencyBound(): bool` → true for `Fixed` and `AmountOff`.
- `PriceSource`: `Base`, `Customer`, `Group`, `All`.
- `RoundingMode`: `HalfUp`, `HalfEven`, `Up`, `Down`.
- `QuantityViolation`: `BelowMinimum = 'below_minimum'`, `InvalidStep = 'invalid_step'`.

Every enum has a `label(): string` method that returns a translated label (`__('b2b-pricing::enums.…')`). Enums **do not** implement Filament's `HasLabel` / `HasColor` (that would make the domain layer depend on Filament, see 2). The Filament layer reads `label()` and maps colors itself, e.g. in `src/Filament/Support/EnumPresenter`.

---

## 6. Price resolution

### 6.1 Public API

```php
use BuildWithNam\B2BPricing\Facades\B2BPrice;

$result = B2BPrice::for($customer)      // Model|null (null = guest)
    ->product($product)                 // Priceable
    ->qty(50)                           // default 1
    ->at(now())                         // default now()
    ->currency('GBP')                   // default config('b2b-pricing.default_currency')
    ->get();                            // PriceResult

// Bulk — must not N+1 (see 6.4)
$results = B2BPrice::for($customer)
    ->currency('GBP')
    ->many([
        [$productA, 10],
        [$productB, 1],
    ]);                                 // Collection<int, PriceResult>, same order as input
```

`many()` returns one result per input row, in input order, even when the same priceable appears more than once (each row is resolved with its own quantity).

The builder is immutable (each method returns a clone) so it can be reused safely.

### 6.2 Algorithm

Input: `customer` (nullable), `priceable`, `qty` (int ≥ 1, else `InvalidArgumentException`), `at`, `currency`.

1. `base = priceable->getB2BBasePrice(currency)`.
2. Determine customer's group: membership group, else the `is_default` group, else none. Guests use the default group if one exists (configurable: `guest_uses_default_group`, default `true`).
3. Load **candidate price lists**:
   - `is_active = true`, not soft-deleted
   - `starts_at` null or ≤ `at`; `ends_at` null or > `at`
   - `currency` null or equals requested currency (when requested currency is `null`, only lists with `currency IS NULL` match)
   - scope matches: `customer` (morph equals customer), `group` (equals customer's group), `all`
   - and has an item for this priceable
4. Choose the winning list using the configured **strategy** (`config('b2b-pricing.strategy')`):
   - `specificity` (default): order by `scope.rank()` desc, then currency-specific before currency-agnostic (a `GBP` list beats a `null` list of the same scope), then `priority` desc, then `id` desc. First wins.
   - `lowest_price`: compute the final unit price for every candidate (steps 5–6) and the quantity violations for every candidate (step 8). Candidates with **no** violations are preferred; among those, the lowest unit price wins. Only if every candidate has violations is the lowest price picked from all of them. Ties are broken by the `specificity` order.
     Strategies implement `Contracts\ResolutionStrategy` (`select(list<Candidate> $candidates, int $basePrice, int $quantity, RoundingMode $rounding): ?Candidate`, where each `Pricing\Candidate` pairs a `PriceList` with its matching `PriceListItem` and loaded `tiers`) and can be swapped by binding a custom class.
5. Within the winning item, pick the tier with the **largest `min_qty` ≤ qty**. If none, use the item's own adjustment.
6. `unit = max(0, adjustment.apply(base, value, rounding))`.
7. No candidate → `unit = base`, `source = Base`.
8. Quantity rules from the winning item (`min_qty`, `qty_step`). When `min_qty` is `null` and `qty_step` is set, the effective `min_qty` defaults to `qty_step` (step 5 ⇒ 5, 10, 15 valid); when both are `null`, both default to 1. Violations are **reported, not thrown**:
   - `qty < min_qty` → `QuantityViolation::BelowMinimum`
   - `(qty - min_qty) % qty_step !== 0` → `QuantityViolation::InvalidStep` (steps count from effective `min_qty`: MOQ 12 step 12 ⇒ 12, 24, 36 valid)
9. Return `PriceResult`.

### 6.3 `PriceResult` (readonly DTO)

```php
final readonly class PriceResult
{
    public int $basePrice;          // minor units
    public int $unitPrice;          // minor units
    public int $quantity;
    public int $lineTotal;          // unitPrice * quantity
    public ?string $currency;
    public PriceSource $source;
    public ?PriceList $priceList;
    public ?PriceListItem $item;
    public ?PriceListItemTier $tier;
    public int $minQty;             // effective, ≥ 1
    public int $qtyStep;            // effective, ≥ 1
    /** @var list<QuantityViolation> */
    public array $violations;
    public string $priceableLabel;
    public ?CustomerGroup $customerGroup;
    /** @var list<PriceList> */
    public array $candidateLists;
    public string $strategyName;

    public function isOrderable(): bool;           // violations empty
    public function assertOrderable(): void;       // throws QuantityViolationException
    public function discountAmount(): int;         // max(0, base - unit)
    public function discountPercentBp(): int;      // basis points using configured rounding; 0 if base = 0 or unit ≥ base (never negative)
    public function nextValidQuantity(): int;      // smallest valid qty ≥ current
    public function explain(): array;              // human-readable steps, see 6.5
    public function toArray(): array;
}
```

### 6.4 Performance

- `many()` must run a number of queries that **does not depend on the number of input rows**. Expected budget:
  - group membership: 1
  - default group: at most 1 (memoized per builder; skipped when membership found)
  - candidate list headers: 1
  - items: 1 per distinct priceable type (`whereIn` on that type's keys)
  - tiers: 1
    The test asserts the exact count for 2 vs 50 rows across two priceable types, and that the count is identical for both.
- Calls to the host's `getB2BBasePrice()` are outside the package's control; the README must warn that a base price read from a relation can itself cause N+1 and should be eager loaded by the host.
- Per-instance memo of customer group within a builder.
- Optional cache (`config('b2b-pricing.cache.enabled')`, default `false`). Version-key approach (no cache tags required, so it works on the file/database drivers).
  - **What is cached:** only candidate list _headers_ (id, scope, target, currency, priority, `starts_at`, `ends_at`, `is_active`) — never items or tiers, so cache entries stay small even for lists with many thousands of items. Items and tiers are still queried per call (within the query budget above).
  - **Keys:** shared entries for `all` + `group` lists per `(group, currency)`, plus a separate entry for `customer` lists per `(customer type, customer id, currency)`. Customers with no customer-scoped lists therefore cost one small entry each.
  - `starts_at`/`ends_at` are filtered in PHP against `$at`, so time-window transitions never go stale.
  - Invalidation: model observers on PriceList / Item / Tier / Member / Group save, delete and restore bump the version key. Query-builder mass updates and deletes do **not** fire observers; the README must say so and point to `B2BPrice::flushCache()` (public method that bumps the version key).

### 6.5 `explain()` output

Example (array of strings, also used in the Filament preview modal):

```
Base price: £12.00 (Product "Olive Oil 5L")
Customer group: Wholesale
Candidate lists: WHOLESALE-2027 (group, priority 10), SUMMER-ALL (all, priority 0)
Strategy: specificity → WHOLESALE-2027
Tier: qty ≥ 50 → 15.00% off
Unit price: £10.20 × 60 = £612.00
Quantity rules: MOQ 12, step 12 → OK
```

Money formatting uses a small internal formatter (`Support\MoneyFormatter`) based on PHP `NumberFormatter` when `intl` is available, falling back to `number_format`. When `currency` is `null`, format as a plain decimal without a currency symbol (using default exponent 2). Minor-unit exponent per currency via a static map (VND/JPY/KRW = 0, most others = 2), overridable in config.

---

## 7. Filament v5 integration

### 7.1 Plugin

```php
use BuildWithNam\B2BPricing\Filament\B2BPricingPlugin;

$panel->plugin(
    B2BPricingPlugin::make()
        ->navigationGroup('B2B Pricing')      // default 'B2B Pricing'
        ->navigationSort(50)
        ->customerGroups()                    // enable resource (default true)
        ->priceLists()                        // enable resource (default true)
        ->authorizeUsing(fn ($user) => true)  // optional gate for all resources
);
```

Resources respect Laravel policies if the host registers them; otherwise `authorizeUsing` callback; otherwise allowed. Because "allowed" means every user who can reach the panel can change prices, the README must state this default explicitly and show an `authorizeUsing` example.

### 7.2 CustomerGroupResource

- Table: name, slug, default (icon), members count, price lists count, sort (reorderable).
- Form: name, slug (auto from name, editable), description, is_default (toggle; setting true un-sets others in a transaction).
- RelationManager **Members**: list customers (morph), attach via customer select (registered customer models, searchable by configured columns), detach. Attaching a customer already in another group moves them (confirm modal says so).
- Delete blocked if group has price lists, **including soft-deleted ones** (their `customer_group_id` would otherwise be nulled by the FK and leave a group-scope list with no group). Show a notification. No "reassign" in v1.

### 7.3 PriceListResource

- Table columns: code, name, scope badge, target (group name / customer label / "Everyone"), currency, priority, items count, active toggle, validity (badge: Active / Scheduled / Expired / Inactive).
- Filters: scope, currency, status (active/scheduled/expired/inactive), trashed.
- Form sections:
  - **General**: name, code (unique), description
  - **Target**: scope (radio, live) → group select **or** customer morph select (only visible field for chosen scope)
  - **Rules**: currency (select of ISO codes from config list, nullable), priority, is_active, starts_at, ends_at
- RelationManager **Items**:
  - Columns: priceable label (or "(deleted)" for an orphaned morph), type label, adjustment (formatted, e.g. "Fixed £9.50", "15.00% off", "£2.00 off"), MOQ, step, tiers count.
  - Form: priceable (MorphToSelect over registered priceables, searchable), adjustment_type (live; `fixed`/`amount_off` not offered when the list's currency is `null`), value input that adapts: money input in major units for fixed/amount_off, converted to minor units using **the list currency's exponent** (`9.50` GBP → `950`, `95000` VND → `95000`), percent input 0–100 with 2 decimals for percent_off (`15` → `1500`). Both are parsed as strings, never through floats (see 3). Then min_qty, qty_step, **tiers repeater** (relationship) with min_qty / adjustment_type / value, ordered by min_qty, validation: unique min_qty, min_qty ≥ 2, ascending.
  - Bulk action: delete. Header action: "Add many products" (multi-select priceables + one adjustment applied to all). Priceables that already have an item in this list are **skipped, not overwritten**; the success notification reports how many were added and how many skipped.
- Record actions: Duplicate price list (copies items + tiers, new code `-COPY` or `-COPY-2`, `-COPY-3`… if taken, truncating the original part so the result fits 60 chars, inactive).
- Header action on list page: **Preview price** (7.4).

### 7.4 Preview Price action

Modal form: customer (optional), priceable, quantity (default 1), date/time (default now), currency. Submit → shows result in the modal: unit price, line total, source, list, tier, violations, and the `explain()` lines. Reusable class `Filament\Actions\PreviewPriceAction` so hosts can put it on their own Product/Customer resources (pre-filling the record).

### 7.5 Pieces for the host's own resources

- `Filament\Forms\CustomerGroupSelect::make()` — drop into the host's Customer form; saves membership via `afterStateUpdated`/`saveRelationshipsUsing`.
- `Filament\RelationManagers\CustomerPriceListsRelationManager` — attach to the host's Customer resource to manage customer-scoped lists.
- `Filament\RelationManagers\PriceableItemsRelationManager` — attach to the host's Product resource to see/edit every list that prices this product.

### 7.6 Filament v5 notes for the implementer

- Use the v4/v5 **Schemas** API (`form(Schema $schema): Schema`, components under `Filament\Schemas\Components\*` for layout and `Filament\Forms\Components\*` for fields; actions under `Filament\Actions\*`). Do **not** use v3 signatures (`form(Form $form)`, `Filament\Tables\Actions\*`).
- Before writing any Filament class, check the installed version's source in `vendor/filament/` to confirm class names and method signatures.

---

## 8. Config file (`config/b2b-pricing.php`)

```php
return [
    'tables' => [
        'customer_groups' => 'b2b_customer_groups',
        'customer_group_members' => 'b2b_customer_group_members',
        'price_lists' => 'b2b_price_lists',
        'price_list_items' => 'b2b_price_list_items',
        'price_list_item_tiers' => 'b2b_price_list_item_tiers',
    ],
    'customers' => [],          // see 4.3
    'priceables' => [],         // see 4.3
    'morph_key_type' => 'int',  // 'int', 'uuid', or 'ulid' — set before running migrations
    'default_currency' => env('B2B_PRICING_CURRENCY'), // null = currency-agnostic
    'currencies' => ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'VND'],
    'currency_exponents' => [], // overrides, e.g. ['VND' => 0]
    'strategy' => 'specificity', // or 'lowest_price' or a class-string implementing ResolutionStrategy
    'rounding' => 'half_up',
    'guest_uses_default_group' => true,
    'cache' => [
        'enabled' => false,
        'store' => null,
        'ttl' => 3600,
    ],
    'models' => [ // allow overriding package models
        'customer_group' => \BuildWithNam\B2BPricing\Models\CustomerGroup::class,
        'customer_group_member' => \BuildWithNam\B2BPricing\Models\CustomerGroupMember::class,
        'price_list' => \BuildWithNam\B2BPricing\Models\PriceList::class,
        'price_list_item' => \BuildWithNam\B2BPricing\Models\PriceListItem::class,
        'price_list_item_tier' => \BuildWithNam\B2BPricing\Models\PriceListItemTier::class,
    ],
];
```

---

## 9. Install experience

```bash
composer require buildwithnam/filament-b2b-pricing
php artisan b2b-pricing:install   # publishes config + migrations, asks to run migrate
```

Then: implement contracts on models, register them in config, add plugin to panel. README must show this in < 2 minutes of reading.

Artisan commands:

- `b2b-pricing:install`
- `b2b-pricing:check` — validates config (registered models implement contracts, morph map present, at most one default group), reports orphaned memberships / customer-scoped lists / items whose morph target no longer exists, and prints a table of results. Exit code non-zero on errors; orphans are warnings only.

---

## 10. Translations

`resources/lang/en/b2b-pricing.php` and `resources/lang/vi/b2b-pricing.php`. Every label, notification, enum label and validation message goes through `__('b2b-pricing::…')`.

---

## 11. Edge cases that must have tests

1. No price lists at all → base price, source Base.
2. Customer null (guest) with and without default group.
3. Customer with no membership falls back to default group.
4. Customer-scope list beats group list even when group list has higher priority (specificity).
5. Same scope → higher priority wins; same priority → newer id wins.
6. `lowest_price` strategy picks cheapest across scopes; tie → specificity order.
7. Inactive, soft-deleted, not-yet-started, expired lists are ignored. `ends_at` is exclusive, `starts_at` inclusive.
8. Currency: list with null currency matches any; list with `GBP` ignored when requesting `USD`.
9. Tier selection: qty exactly on boundary, between tiers, above highest tier, below first tier.
10. percent_off 0% and 100%; amount_off larger than base → 0; fixed higher than base is allowed.
11. Rounding modes on odd values (e.g. base 999, 15% off).
12. MOQ only; step only; MOQ + step; `nextValidQuantity()` correct for each.
13. qty < 1 throws.
14. `many()` query count is constant for 2 vs 50 rows across two priceable types.
15. Priceable with base price 0.
16. Cache enabled: editing a tier invalidates cached result.
17. Model validation: wrong scope/target combos rejected; ends_at before starts_at rejected.
18. Setting a group as default un-sets the previous default.
19. Deleting a customer group with price lists (including soft-deleted ones) is blocked.
20. Currency-agnostic list rejects `fixed`/`amount_off` items and tiers; changing a list's currency to `null` is rejected while such rows exist.
21. Request with currency `null` only matches currency-agnostic lists.
22. Same scope: a currency-specific list beats a currency-agnostic one even with lower priority.
23. Customer-scope list for `Customer#1` does not match another morph type with id 1.
24. `lowest_price` prefers an orderable candidate over a cheaper one with quantity violations.
25. Soft-deleted list frees its code for reuse; restore strips the suffix when possible and keeps it when the code is taken.
26. `many()` preserves input order, including duplicated priceables with different quantities.
27. Money formatting for exponent 0 (VND) and 2 (GBP), and for `null` currency.
28. Custom strategy class from config is resolved and used.
29. Deleting a customer / priceable through the traits removes its membership, customer lists, or items.
30. `discountPercentBp()` is 0 when a `fixed` price is above base.

---

## 12. Quality bar

- `declare(strict_types=1);` in every PHP file.
- Larastan level 8 clean (baseline not allowed for package code).
- Pint (Laravel preset) clean.
- Pest coverage ≥ 90% on `src/Pricing` and `src/Models`; Filament resources covered by Livewire tests (render, create, edit, validation, actions).
- Pest arch tests: no `dd/dump/ray`, all enums backed, DTOs final readonly, domain namespaces (`Pricing`, `Models`, `Enums`, `Contracts`, `Concerns`, `Support`) do not depend on `Filament\*` (see 2).
- CI: GitHub Actions matrix PHP 8.3/8.4/8.5 × Laravel 12/13 × prefer-lowest/prefer-stable (exclude combinations a Laravel version does not support); coverage job with `pcov`; separate jobs for Pint and Larastan.
