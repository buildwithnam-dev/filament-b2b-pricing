<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing;

use BuildWithNam\B2BPricing\Contracts\Priceable;
use BuildWithNam\B2BPricing\Contracts\ResolutionStrategy;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Enums\PriceSource;
use BuildWithNam\B2BPricing\Enums\QuantityViolation;
use BuildWithNam\B2BPricing\Enums\RoundingMode;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Models\PriceListItemTier;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class PriceResolver
{
    public function __construct(
        private readonly CandidateLoader $loader,
        private readonly ResolutionStrategy $strategy,
    ) {}

    public function for(?Model $customer): PriceQuery
    {
        return (new PriceQuery($this))->for($customer);
    }

    public function product(Priceable&Model $product): PriceQuery
    {
        return (new PriceQuery($this))->product($product);
    }

    public function qty(int $qty): PriceQuery
    {
        return (new PriceQuery($this))->qty($qty);
    }

    public function at(CarbonInterface $at): PriceQuery
    {
        return (new PriceQuery($this))->at($at);
    }

    public function currency(?string $currency): PriceQuery
    {
        return (new PriceQuery($this))->currency($currency);
    }

    /**
     * @param  iterable<int, array{0: Priceable&Model, 1: int}>  $items
     * @return Collection<int, PriceResult>
     */
    public function many(iterable $items): Collection
    {
        return (new PriceQuery($this))->many($items);
    }

    public function resolve(
        Priceable&Model $priceable,
        ?Model $customer = null,
        int $qty = 1,
        ?CarbonInterface $at = null,
        ?string $currency = null,
        ?CustomerGroup $resolvedGroup = null,
        bool $groupResolved = false,
        bool $currencySet = false,
    ): PriceResult {
        $results = $this->resolveMany(
            [[$priceable, $qty]],
            $customer,
            $at,
            $currency,
            $resolvedGroup,
            $groupResolved,
            $currencySet,
        );

        /** @var PriceResult $first */
        $first = $results->first();

        return $first;
    }

    /**
     * @param  iterable<int, array{0: Priceable&Model, 1: int}>  $items
     * @return Collection<int, PriceResult>
     */
    public function resolveMany(
        iterable $items,
        ?Model $customer = null,
        ?CarbonInterface $at = null,
        ?string $currency = null,
        ?CustomerGroup $resolvedGroup = null,
        bool $groupResolved = false,
        bool $currencySet = false,
    ): Collection {
        $rows = [];
        $priceables = [];

        foreach ($items as $row) {
            [$priceable, $qty] = $row;

            if ($qty < 1) {
                throw new InvalidArgumentException("Quantity must be at least 1, got {$qty}.");
            }

            $rows[] = [$priceable, $qty];
            $priceables[] = $priceable;
        }

        if ($rows === []) {
            return new Collection;
        }

        $effectiveAt = $at ?? now();
        $effectiveCurrency = $this->normalizeCurrency($currency, $currencySet);
        $rounding = $this->roundingMode();
        $group = $groupResolved ? $resolvedGroup : $this->loader->resolveCustomerGroup($customer);

        $loaded = $this->loader->load(
            $priceables,
            $customer,
            $group,
            $effectiveAt,
            $effectiveCurrency,
        );

        $results = [];

        foreach ($rows as [$priceable, $qty]) {
            $results[] = $this->resolveRow(
                $priceable,
                $qty,
                $effectiveCurrency,
                $rounding,
                $group,
                $loaded,
            );
        }

        return new Collection($results);
    }

    public function resolveCustomerGroup(?Model $customer): ?CustomerGroup
    {
        return $this->loader->resolveCustomerGroup($customer);
    }

    private function resolveRow(
        Priceable&Model $priceable,
        int $qty,
        ?string $currency,
        RoundingMode $rounding,
        ?CustomerGroup $group,
        LoadedCandidates $loaded,
    ): PriceResult {
        $base = $priceable->getB2BBasePrice($currency);
        $morphClass = $priceable->getMorphClass();
        /** @var int|string $key */
        $key = $priceable->getKey();

        $candidates = $loaded->candidatesForPriceable($morphClass, $key);
        $candidateLists = array_map(
            static fn (Candidate $candidate): PriceList => $candidate->priceList,
            $candidates,
        );
        $winner = $this->strategy->select($candidates, $base, $qty, $rounding);

        if ($winner === null) {
            $unitPrice = max(0, $base);

            return new PriceResult(
                basePrice: $base,
                unitPrice: $unitPrice,
                quantity: $qty,
                lineTotal: $unitPrice * $qty,
                currency: $currency,
                source: PriceSource::Base,
                priceList: null,
                item: null,
                tier: null,
                minQty: 1,
                qtyStep: 1,
                violations: [],
                priceableLabel: $priceable->getB2BLabel(),
                customerGroup: $group,
                candidateLists: $candidateLists,
                strategyName: $this->strategy->name(),
                rounding: $rounding,
            );
        }

        $winningList = $winner->priceList;
        $item = $winner->item;
        $tier = $this->selectTier($item, $qty);

        $adjustmentType = $tier !== null ? $tier->adjustment_type : $item->adjustment_type;
        $adjustmentValue = $tier !== null ? $tier->value : $item->value;

        $unitPrice = max(0, $adjustmentType->apply($base, $adjustmentValue, $rounding));

        $qtyStep = max(1, $item->qty_step ?? 1);
        // When MOQ is omitted on a step-only item, steps start from qty_step (e.g. step 5 => 5, 10, 15).
        $minQty = max(1, $item->min_qty ?? $qtyStep);

        return new PriceResult(
            basePrice: $base,
            unitPrice: $unitPrice,
            quantity: $qty,
            lineTotal: $unitPrice * $qty,
            currency: $currency,
            source: $this->sourceForList($winningList),
            priceList: $winningList,
            item: $item,
            tier: $tier,
            minQty: $minQty,
            qtyStep: $qtyStep,
            violations: $this->detectViolations($qty, $minQty, $qtyStep),
            priceableLabel: $priceable->getB2BLabel(),
            customerGroup: $group,
            candidateLists: $candidateLists,
            strategyName: $this->strategy->name(),
            rounding: $rounding,
        );
    }

    private function selectTier(PriceListItem $item, int $qty): ?PriceListItemTier
    {
        $selected = null;

        foreach ($item->tiers as $tier) {
            if ($tier->min_qty <= $qty) {
                $selected = $tier;
            } else {
                break;
            }
        }

        return $selected;
    }

    /**
     * @return list<QuantityViolation>
     */
    private function detectViolations(int $qty, int $minQty, int $qtyStep): array
    {
        $violations = [];

        if ($qty < $minQty) {
            $violations[] = QuantityViolation::BelowMinimum;
        }

        if (($qty - $minQty) % $qtyStep !== 0) {
            $violations[] = QuantityViolation::InvalidStep;
        }

        return $violations;
    }

    private function sourceForList(PriceList $list): PriceSource
    {
        return match ($list->scope) {
            PriceListScope::Customer => PriceSource::Customer,
            PriceListScope::Group => PriceSource::Group,
            PriceListScope::All => PriceSource::All,
        };
    }

    private function normalizeCurrency(?string $currency, bool $currencySet): ?string
    {
        if (! $currencySet && $currency === null) {
            $default = config('b2b-pricing.default_currency');
            $currency = is_string($default) && $default !== '' ? $default : null;
        }

        return $currency !== null && $currency !== '' ? strtoupper($currency) : null;
    }

    private function roundingMode(): RoundingMode
    {
        /** @var string $configured */
        $configured = config('b2b-pricing.rounding', 'half_up');

        return RoundingMode::from($configured);
    }
}
