# Implementation Plan — Filament B2B Pricing v1.0

Reference: `docs/SPEC.md` (section numbers in brackets).

## Release plan: MVP first

Every item is tagged:

- **`[MVP]`** — ships in `v0.1.0`: a working, demoable package (resolver + core Filament screens + Preview Price + public demo).
- **`[v1.0]`** — completes the SPEC; ships in `v1.0.0`.

Work in **two passes**:

1. **MVP pass:** go through Phases 0 → 6 doing only `[MVP]` items. Each phase ends when its **MVP accept** criteria pass. Then tag `v0.1.0`.
2. **v1.0 pass:** go through Phases 0 → 6 again doing only `[v1.0]` items, until every **v1.0 accept** passes. Then tag `v1.0.0`.

Within a pass, phases stay **in order**. Each phase ends with: all tests green, Pint clean, Larastan clean, one or more focused commits. Do not start a `[v1.0]` item before `v0.1.0` is tagged.

The SPEC describes the full v1.0. During the MVP pass, behaviour of features not yet built is simply absent — do not stub it, and do not let MVP code contradict the SPEC.

---

## Phase 0 — Skeleton & tooling

- [x] `[MVP]` `composer.json`: name, PSR-4 `BuildWithNam\B2BPricing\` → `src/`, tests namespace, PHP ^8.3, `illuminate/contracts` ^12.0|^13.0, `filament/filament` ^5.0, `spatie/laravel-package-tools`.
- [x] `[MVP]` Dev deps: testbench, pest (+ laravel, livewire, arch plugins), larastan, pint.
- [x] `[MVP]` `config/b2b-pricing.php` with every key from [SPEC 8] (defaults only; behaviour comes in later phases).
- [x] `[MVP]` `B2BPricingServiceProvider` via package-tools: config, migrations, translations, commands.
- [x] `[MVP]` `tests/TestCase.php` on Testbench with SQLite in-memory, Filament + Livewire providers registered, a test panel.
- [x] `[MVP]` Test fixtures: `tests/Fixtures/Models/Product` (implements `Priceable`, price in `price` int column), `Variant` (second priceable type), `Customer` (implements `B2BCustomer`), with fixture migrations + factories.
- [x] `[MVP]` `phpstan.neon` (level 8), `pint.json`, `phpunit.xml`.
- [x] `[MVP]` `.github/workflows/tests.yml`, `pint.yml`, `phpstan.yml` [SPEC 12].
- [x] `[MVP]` `.gitattributes` export-ignore for tests/docs/CI files.
- [x] `[MVP]` Pest arch tests [SPEC 12].

**MVP accept:** `composer test`, `composer lint`, `composer analyse` all run and pass on the skeleton (service provider, config and one smoke test, so Larastan has files to analyse). CI is green.

---

## Phase 1 — Domain: enums, migrations, models, contracts

- [x] `[MVP]` Enums `PriceListScope`, `AdjustmentType`, `PriceSource`, `RoundingMode`, `QuantityViolation` with translated `label()`; no Filament interfaces [SPEC 5.6, 2].
- [x] `[MVP]` `lang/en` + `lang/vi` skeleton with enum labels and model validation messages [SPEC 10].
- [x] `[MVP]` `AdjustmentType::apply()` with integer-only math (`intdiv` + remainder, no `round()`) and rounding modes [SPEC 3].
- [x] `[MVP]` Migrations for all 5 tables with configurable names [SPEC 5].
- [x] `[MVP]` Models + relations + casts; model class resolution through `config('b2b-pricing.models')`.
- [x] `[MVP]` `PriceList` saving validation (scope/target, dates, no `null` currency while currency-bound rows exist) [SPEC 3, 5.3]; query scopes `active()`, `validAt($at)`, `forCurrency($c)`, `status` accessor (Active/Scheduled/Expired/Inactive).
- [x] `[MVP]` `PriceList` soft-delete code suffix and restore handling [SPEC 5.3].
- [x] `[MVP]` `PriceListItem` and `PriceListItemTier` saving validation, incl. currency-bound adjustments rejected on currency-agnostic lists [SPEC 3, 5.4, 5.5].
- [x] `[MVP]` `CustomerGroup` default-group exclusivity (transaction) and delete guard counting soft-deleted lists [SPEC 7.2].
- [x] `[MVP]` Contracts `Priceable`, `B2BCustomer`, `ResolutionStrategy`; traits `InteractsWithB2BPricing`, `HasB2BPricing` with relations and membership methods [SPEC 4]. (`b2bPrice()` shortcut comes in Phase 2.)
- [ ] `[v1.0]` `deleted` cleanup listeners in both traits (membership, customer lists, items; force-delete only for `SoftDeletes` hosts) [SPEC 4.1, 4.2].

**MVP accept:** unit tests for every enum method (incl. rounding table), model validation, scopes, soft-delete/restore, default group, delete guard, trait relations. Edge cases 17–20, 25 [SPEC 11] pass.
**v1.0 accept:** edge case 29 passes.

---

## Phase 2 — Price resolver (core — spend the most care here)

- [x] `[MVP]` `Pricing\PriceResult` readonly DTO with all methods [SPEC 6.3].
- [x] `[MVP]` `Pricing\CandidateLoader` — loads candidate lists + items + tiers for one or many priceables in a fixed number of queries [SPEC 6.4].
- [x] `[MVP]` `Pricing\Strategies\SpecificityStrategy` (incl. currency-specific over agnostic) [SPEC 6.2 step 4].
- [x] `[MVP]` `Pricing\PriceResolver` (algorithm) + immutable `Pricing\PriceQuery` builder (`for/product/qty/at/currency/get/many`) [SPEC 6.1–6.2].
- [x] `[MVP]` `Facades\B2BPrice`; container binding; strategy resolution from config for the `specificity` alias.
- [x] `[MVP]` `InteractsWithB2BPricing::b2bPrice()` shortcut [SPEC 4.1].
- [x] `[MVP]` Quantity rule checks + `nextValidQuantity()` [SPEC 6.2 step 8].
- [x] `[MVP]` `Support\MoneyFormatter` + currency exponent map [SPEC 6.5].
- [x] `[MVP]` `explain()` lines [SPEC 6.5].
- [ ] `[v1.0]` `Pricing\Strategies\LowestPriceStrategy` (orderable candidates first) [SPEC 6.2 step 4].
- [ ] `[v1.0]` Strategy resolution for the `lowest_price` alias and custom class-strings [SPEC 8].

**MVP accept:** edge cases 1–5, 7–15, 21–23, 26, 27, 30 [SPEC 11] each have a dedicated, readable Pest test (use datasets for tier/rounding matrices). Query-count test for `many()` asserts the exact budget from [SPEC 6.4]. Domain code has no Filament imports (arch test).
**v1.0 accept:** edge cases 6, 24, 28 pass.

---

## Phase 3 — Optional cache

- [ ] `[v1.0]` Version-key cache of candidate list headers (not items/tiers) around `CandidateLoader` when enabled, with shared group keys and per-customer keys [SPEC 6.4].
- [ ] `[v1.0]` Observers on all package models (save, delete, restore) bump the version key.
- [ ] `[v1.0]` `B2BPrice::flushCache()` for hosts that mass-update package tables.

**MVP accept:** nothing to build; `cache.enabled` stays `false` and is ignored.
**v1.0 accept:** edge case 16 passes; with cache disabled behaviour is identical (run the Phase 2 suite twice via dataset `[cache off, cache on]`).

---

## Phase 4 — Filament plugin & resources

Before writing: read `vendor/filament/filament` source for v5 class names/signatures [SPEC 7.6].

- [ ] `[MVP]` `B2BPricingPlugin` with fluent options + authorization hook [SPEC 7.1].
- [ ] `[MVP]` `CustomerGroupResource` + Members relation manager [SPEC 7.2].
- [ ] `[MVP]` `PriceListResource` (table, filters, form with live scope switching) [SPEC 7.3].
- [ ] `[MVP]` `Filament\Support\EnumPresenter` (labels/colors for enums, since enums don't implement Filament interfaces) [SPEC 5.6].
- [ ] `[MVP]` Items relation manager incl. money/percent input conversion (string parsing, list currency exponent), currency-bound types hidden on agnostic lists, "(deleted)" label for orphans, and tiers repeater with validation [SPEC 3, 7.3].
- [ ] `[MVP]` `PreviewPriceAction` reusable action + modal result view [SPEC 7.4].
- [ ] `[MVP]` All strings translated (en + vi) [SPEC 10].
- [ ] `[v1.0]` "Add many products" header action (skips existing items); "Duplicate price list" record action [SPEC 7.3].
- [ ] `[v1.0]` Host pieces: `CustomerGroupSelect`, `CustomerPriceListsRelationManager`, `PriceableItemsRelationManager` [SPEC 7.5].

**MVP accept:** Livewire tests: each page renders; create/edit/delete price list for each scope; scope switch hides/shows the right target field; item money input `9.50` on a GBP list stores `950` and `95000` on a VND list stores `95000`, percent `15` stores `1500`; `fixed`/`amount_off` not offered on a currency-agnostic list; tier validation errors appear; preview action shows the expected unit price for a seeded scenario; members attach moves customer between groups; `authorizeUsing` returning false blocks every resource.
**v1.0 accept:** "Add many products" skips existing items and reports counts; duplicate copies items + tiers with a free `-COPY` code; each host piece renders and saves on a fixture host resource.

---

## Phase 5 — Commands & DX

- [ ] `[MVP]` `b2b-pricing:install` [SPEC 9].
- [ ] `[v1.0]` `b2b-pricing:check` incl. orphan report [SPEC 9, 4.2].
- [ ] `[v1.0]` Boot-time config validation in debug/testing [SPEC 4.3].

**MVP accept:** install command test (publishes config + migrations, exit code 0).
**v1.0 accept:** command tests (output + exit codes) for valid config, broken config (non-zero exit), and orphaned rows (warning, zero exit).

---

## Phase 6 — Docs, demo & release

- [ ] `[MVP]` Testbench workbench under `workbench/` with a seeder that tells a story: 3 groups (Retail default, Wholesale, VIP), ~20 products in two priceable types, lists for every scope incl. tiers, MOQ/step, a scheduled and an expired list, at least one GBP and one VND list.
- [ ] `[MVP]` Screenshots/GIF actually captured from the workbench (list page, price list edit with tiers, preview modal with `explain()`, customer group members) and saved under `art/`; `docs/SCREENSHOTS.md` lists what each shows.
- [ ] `[MVP]` `README.md` (English) covering MVP features: one-paragraph pitch, screenshots, live demo link, requirements table, install in 4 steps, contracts example, resolver examples (single + `many()`), rounding config, currency rules (agnostic lists are percent-only), authorization default + `authorizeUsing` example, eager-load base prices note, morph map advice, testing, changelog/license links. Roadmap section lists the `[v1.0]` features as "coming in v1.0".
- [ ] `[MVP]` `CHANGELOG.md` (Keep a Changelog), `LICENSE.md` (MIT).
- [ ] `[MVP]` Public demo: deploy the workbench demo with seeded data, a demo login shown on the login page, write actions allowed but data reset on a schedule. Exact hosting is the maintainer's choice — ask before deploying anywhere.
- [ ] `[MVP]` Tag `v0.1.0`.
- [ ] `[v1.0]` README sections for the `[v1.0]` features: `lowest_price` and custom strategies, caching (`flushCache()` after mass updates), Filament host-integration snippets, `b2b-pricing:check`. Remove them from the roadmap.
- [ ] `[v1.0]` `CONTRIBUTING.md` (short), `SECURITY.md`.
- [ ] `[v1.0]` Submit to the Filament plugin directory.
- [ ] `[v1.0]` Final pass: Larastan 8, Pint, full CI matrix green. Tag `v1.0.0`.

**MVP accept:** following the README alone gets a working Preview Price result in under 10 minutes. Verify it in a throwaway **fresh Laravel 12 + Filament v5 app** created outside the repo (`laravel new`, then `composer require` the package from a local path repository). The public demo URL loads and the preview modal works there.
**v1.0 accept:** the same fresh-app check passes again with every `[v1.0]` feature documented in the README.

---

## After v1.0 (do NOT build now)

- Demo app `b2b-wholesale-portal` using this package (customer-facing ordering: approval, quick order by SKU/CSV, reorder).
- Pro add-ons: CSV import/export, RFQ/quotes, credit limit & terms, account approval, scheduled price changes, Lunar adapter.
