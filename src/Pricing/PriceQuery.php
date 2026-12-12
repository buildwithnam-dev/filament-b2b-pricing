<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing;

use BuildWithNam\B2BPricing\Contracts\Priceable;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use InvalidArgumentException;

final class PriceQuery
{
    private ?Model $customer = null;

    /** @var (Priceable&Model)|null */
    private ?Model $product = null;

    private int $qty = 1;

    private ?CarbonInterface $at = null;

    private ?string $currency = null;

    private bool $currencySet = false;

    private CustomerGroupMemo $groupMemo;

    public function __construct(
        private readonly PriceResolver $resolver,
    ) {
        $this->groupMemo = new CustomerGroupMemo;
    }

    public function for(?Model $customer): self
    {
        $clone = clone $this;
        $clone->customer = $customer;
        $clone->groupMemo = new CustomerGroupMemo;

        return $clone;
    }

    public function product(Priceable&Model $product): self
    {
        $clone = clone $this;
        $clone->product = $product;

        return $clone;
    }

    public function qty(int $qty): self
    {
        if ($qty < 1) {
            throw new InvalidArgumentException("Quantity must be at least 1, got {$qty}.");
        }

        $clone = clone $this;
        $clone->qty = $qty;

        return $clone;
    }

    public function at(CarbonInterface $at): self
    {
        $clone = clone $this;
        $clone->at = $at;

        return $clone;
    }

    public function currency(?string $currency): self
    {
        $clone = clone $this;
        $clone->currency = $currency !== null && $currency !== '' ? strtoupper($currency) : null;
        $clone->currencySet = true;

        return $clone;
    }

    public function get(): PriceResult
    {
        if ($this->product === null) {
            throw new InvalidArgumentException('A priceable product must be set before calling get().');
        }

        $group = $this->memoizedGroup();

        return $this->resolver->resolve(
            priceable: $this->product,
            customer: $this->customer,
            qty: $this->qty,
            at: $this->at,
            currency: $this->currency,
            resolvedGroup: $group,
            groupResolved: true,
            currencySet: $this->currencySet,
        );
    }

    /**
     * @param  iterable<int, array{0: Priceable&Model, 1: int}>  $items
     * @return Collection<int, PriceResult>
     */
    public function many(iterable $items): Collection
    {
        $group = $this->memoizedGroup();

        return $this->resolver->resolveMany(
            items: $items,
            customer: $this->customer,
            at: $this->at,
            currency: $this->currency,
            resolvedGroup: $group,
            groupResolved: true,
            currencySet: $this->currencySet,
        );
    }

    private function memoizedGroup(): ?CustomerGroup
    {
        if (! $this->groupMemo->resolved) {
            $this->groupMemo->group = $this->resolver->resolveCustomerGroup($this->customer);
            $this->groupMemo->resolved = true;
        }

        return $this->groupMemo->group;
    }
}
