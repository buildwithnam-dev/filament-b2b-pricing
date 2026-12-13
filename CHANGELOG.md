# Changelog

All notable changes to `filament-b2b-pricing` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-12-13

### Added

- Model-agnostic `Priceable` and `B2BCustomer` contracts with `InteractsWithB2BPricing` and `HasB2BPricing` traits
- Customer groups (`b2b_customer_groups`, `b2b_customer_group_members`) with unique slug generation, transactional default-group exclusivity, and delete guard
- Scoped price lists (`all`, `group`, `customer`) with priority, active window (`starts_at`/`ends_at`), currency filtering, and safe soft-delete/restore code handling
- Price list items and quantity tiers with `fixed`, `percent_off`, and `amount_off` adjustments, MOQ, and quantity step rules
- Integer-only pricing math with `half_up`, `half_even`, `up`, and `down` rounding modes and string-based `AmountParser`
- `B2BPrice` facade, immutable `PriceQuery`, constant-query-budget `many()` loader, `SpecificityStrategy`, `PriceResult`, and `explain()` trace
- Filament v5 `B2BPricingPlugin`, `CustomerGroupResource` (with `MembersRelationManager`), `PriceListResource` (with `ItemsRelationManager`), `PreviewPriceAction`, and `EnumPresenter`
- `b2b-pricing:install` Artisan command, `en` + `vi` translations, and Testbench workbench

[Unreleased]: https://github.com/buildwithnam-dev/filament-b2b-pricing/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/buildwithnam-dev/filament-b2b-pricing/releases/tag/v0.1.0
