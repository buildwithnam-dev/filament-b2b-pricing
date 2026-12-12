<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Facades;

use BuildWithNam\B2BPricing\Contracts\Priceable;
use BuildWithNam\B2BPricing\Pricing\PriceQuery;
use BuildWithNam\B2BPricing\Pricing\PriceResolver;
use BuildWithNam\B2BPricing\Pricing\PriceResult;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;

/**
 * @method static PriceQuery for(?Model $customer)
 * @method static PriceQuery product(Priceable&Model $product)
 * @method static PriceQuery qty(int $qty)
 * @method static PriceQuery at(CarbonInterface $at)
 * @method static PriceQuery currency(?string $currency)
 * @method static Collection<int, PriceResult> many(iterable<int, array{0: Priceable&Model, 1: int}> $items)
 *
 * @see PriceResolver
 */
final class B2BPrice extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PriceResolver::class;
    }
}
