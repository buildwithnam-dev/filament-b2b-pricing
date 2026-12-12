<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing;

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceSource;
use BuildWithNam\B2BPricing\Enums\QuantityViolation;
use BuildWithNam\B2BPricing\Enums\RoundingMode;
use BuildWithNam\B2BPricing\Exceptions\QuantityViolationException;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Models\PriceListItemTier;
use BuildWithNam\B2BPricing\Support\MoneyFormatter;

final readonly class PriceResult
{
    /**
     * @param  list<QuantityViolation>  $violations
     * @param  list<PriceList>  $candidateLists
     */
    public function __construct(
        public int $basePrice,
        public int $unitPrice,
        public int $quantity,
        public int $lineTotal,
        public ?string $currency,
        public PriceSource $source,
        public ?PriceList $priceList,
        public ?PriceListItem $item,
        public ?PriceListItemTier $tier,
        public int $minQty,
        public int $qtyStep,
        public array $violations,
        public string $priceableLabel,
        public ?CustomerGroup $customerGroup,
        public array $candidateLists,
        public string $strategyName,
        public RoundingMode $rounding = RoundingMode::HalfUp,
    ) {}

    public function isOrderable(): bool
    {
        return $this->violations === [];
    }

    public function assertOrderable(): void
    {
        if (! $this->isOrderable()) {
            throw QuantityViolationException::forResult($this);
        }
    }

    public function discountAmount(): int
    {
        return max(0, $this->basePrice - $this->unitPrice);
    }

    public function discountPercentBp(): int
    {
        if ($this->basePrice <= 0 || $this->unitPrice >= $this->basePrice) {
            return 0;
        }

        return $this->rounding->divideAndRound(
            ($this->basePrice - $this->unitPrice) * 10000,
            $this->basePrice,
        );
    }

    public function nextValidQuantity(): int
    {
        $min = max(1, $this->minQty);
        $step = max(1, $this->qtyStep);

        if ($this->quantity <= $min) {
            return $min;
        }

        $remainder = ($this->quantity - $min) % $step;

        if ($remainder === 0) {
            return $this->quantity;
        }

        return $this->quantity + ($step - $remainder);
    }

    /**
     * @return list<string>
     */
    public function explain(): array
    {
        $lines = [];

        $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.base_price', [
            'price' => MoneyFormatter::format($this->basePrice, $this->currency),
            'label' => $this->priceableLabel,
        ]);

        $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.customer_group', [
            'group' => $this->customerGroup !== null
                ? $this->customerGroup->name
                : (string) __('b2b-pricing::b2b-pricing.explain.none'),
        ]);

        if ($this->candidateLists === []) {
            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.candidate_lists', [
                'lists' => (string) __('b2b-pricing::b2b-pricing.explain.none'),
            ]);
            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.strategy', [
                'strategy' => $this->strategyName,
                'winner' => PriceSource::Base->label(),
            ]);
        } else {
            $formattedCandidates = array_map(
                static fn (PriceList $list): string => sprintf(
                    '%s (%s, priority %d)',
                    $list->code,
                    $list->scope->value,
                    $list->priority,
                ),
                $this->candidateLists,
            );

            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.candidate_lists', [
                'lists' => implode(', ', $formattedCandidates),
            ]);
            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.strategy', [
                'strategy' => $this->strategyName,
                'winner' => $this->priceList !== null ? $this->priceList->code : PriceSource::Base->label(),
            ]);
        }

        if ($this->tier !== null) {
            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.tier', [
                'min_qty' => $this->tier->min_qty,
                'adjustment' => $this->formatAdjustment($this->tier->adjustment_type, $this->tier->value),
            ]);
        } elseif ($this->item !== null) {
            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.item_adjustment', [
                'adjustment' => $this->formatAdjustment($this->item->adjustment_type, $this->item->value),
            ]);
        }

        $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.unit_price', [
            'unit' => MoneyFormatter::format($this->unitPrice, $this->currency),
            'qty' => $this->quantity,
            'total' => MoneyFormatter::format($this->lineTotal, $this->currency),
        ]);

        if ($this->violations === []) {
            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.quantity_rules_ok', [
                'min_qty' => $this->minQty,
                'step' => $this->qtyStep,
            ]);
        } else {
            $violationLabels = array_map(
                static fn (QuantityViolation $violation): string => $violation->label(),
                $this->violations,
            );

            $lines[] = (string) __('b2b-pricing::b2b-pricing.explain.quantity_rules_violation', [
                'min_qty' => $this->minQty,
                'step' => $this->qtyStep,
                'violations' => implode(', ', $violationLabels),
                'next_valid' => $this->nextValidQuantity(),
            ]);
        }

        return $lines;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'base_price' => $this->basePrice,
            'unit_price' => $this->unitPrice,
            'quantity' => $this->quantity,
            'line_total' => $this->lineTotal,
            'currency' => $this->currency,
            'source' => $this->source->value,
            'price_list_id' => $this->priceList?->id,
            'price_list_code' => $this->priceList?->code,
            'item_id' => $this->item?->id,
            'tier_id' => $this->tier?->id,
            'min_qty' => $this->minQty,
            'qty_step' => $this->qtyStep,
            'violations' => array_map(
                static fn (QuantityViolation $violation): string => $violation->value,
                $this->violations,
            ),
            'orderable' => $this->isOrderable(),
            'discount_amount' => $this->discountAmount(),
            'discount_percent_bp' => $this->discountPercentBp(),
            'next_valid_quantity' => $this->nextValidQuantity(),
        ];
    }

    private function formatAdjustment(AdjustmentType $type, int $value): string
    {
        return match ($type) {
            AdjustmentType::Fixed => (string) __('b2b-pricing::b2b-pricing.explain.adjustment_fixed', [
                'amount' => MoneyFormatter::format($value, $this->currency),
            ]),
            AdjustmentType::PercentOff => (string) __('b2b-pricing::b2b-pricing.explain.adjustment_percent_off', [
                'percent' => MoneyFormatter::formatBasisPoints($value),
            ]),
            AdjustmentType::AmountOff => (string) __('b2b-pricing::b2b-pricing.explain.adjustment_amount_off', [
                'amount' => MoneyFormatter::format($value, $this->currency),
            ]),
        };
    }
}
