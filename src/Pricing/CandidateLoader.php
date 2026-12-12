<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing;

use BuildWithNam\B2BPricing\Contracts\Priceable;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Models\PriceListItemTier;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

final class CandidateLoader
{
    public function resolveCustomerGroup(?Model $customer): ?CustomerGroup
    {
        if ($customer !== null) {
            /** @var CustomerGroup|null $group */
            $group = PackageModels::customerGroup()::query()
                ->whereHas('members', function (Builder $query) use ($customer): void {
                    $query->where('customer_type', $customer->getMorphClass())
                        ->where('customer_id', $customer->getKey());
                })
                ->first();

            if ($group !== null) {
                return $group;
            }
        } elseif (! config('b2b-pricing.guest_uses_default_group', true)) {
            return null;
        }

        /** @var CustomerGroup|null $defaultGroup */
        $defaultGroup = PackageModels::customerGroup()::query()
            ->where('is_default', true)
            ->first();

        return $defaultGroup;
    }

    /**
     * @param  list<Priceable&Model>  $priceables
     */
    public function load(
        array $priceables,
        ?Model $customer,
        ?CustomerGroup $group,
        CarbonInterface $at,
        ?string $currency,
    ): LoadedCandidates {
        if ($priceables === []) {
            return new LoadedCandidates([], []);
        }

        /** @var Collection<int, PriceList> $lists */
        $lists = PackageModels::priceList()::query()
            ->active()
            ->validAt($at)
            ->forCurrency($currency)
            ->where(function (Builder $query) use ($customer, $group): void {
                $query->where('scope', PriceListScope::All);

                if ($group !== null) {
                    $query->orWhere(function (Builder $sub) use ($group): void {
                        $sub->where('scope', PriceListScope::Group)
                            ->where('customer_group_id', $group->getKey());
                    });
                }

                if ($customer !== null) {
                    $query->orWhere(function (Builder $sub) use ($customer): void {
                        $sub->where('scope', PriceListScope::Customer)
                            ->where('customer_type', $customer->getMorphClass())
                            ->where('customer_id', $customer->getKey());
                    });
                }
            })
            ->get();

        if ($lists->isEmpty()) {
            return new LoadedCandidates([], []);
        }

        /** @var array<int, PriceList> $listsById */
        $listsById = $lists->keyBy('id')->all();
        $listIds = array_keys($listsById);

        /** @var array<string, list<int|string>> $keysByType */
        $keysByType = [];

        foreach ($priceables as $priceable) {
            $morphClass = $priceable->getMorphClass();
            /** @var int|string $key */
            $key = $priceable->getKey();
            $keysByType[$morphClass][] = $key;
        }

        /** @var array<string, array<int, PriceListItem>> $itemsByPriceableKey */
        $itemsByPriceableKey = [];
        /** @var array<int, PriceListItem> $itemsById */
        $itemsById = [];

        foreach ($keysByType as $morphClass => $keys) {
            $uniqueKeys = array_values(array_unique($keys, SORT_REGULAR));

            /** @var Collection<int, PriceListItem> $items */
            $items = PackageModels::priceListItem()::query()
                ->whereIn('price_list_id', $listIds)
                ->where('priceable_type', $morphClass)
                ->whereIn('priceable_id', $uniqueKeys)
                ->get();

            foreach ($items as $item) {
                $priceableKey = "{$item->priceable_type}|{$item->priceable_id}";
                $itemsByPriceableKey[$priceableKey][$item->price_list_id] = $item;
                $itemsById[$item->id] = $item;
            }
        }

        if ($itemsById !== []) {
            /** @var Collection<int, PriceListItemTier> $tiers */
            $tiers = PackageModels::priceListItemTier()::query()
                ->whereIn('price_list_item_id', array_keys($itemsById))
                ->orderBy('min_qty')
                ->get();

            $tiersGrouped = $tiers->groupBy('price_list_item_id');

            foreach ($itemsById as $itemId => $item) {
                $item->setRelation('tiers', $tiersGrouped->get($itemId, new Collection));
            }
        }

        return new LoadedCandidates($listsById, $itemsByPriceableKey);
    }
}
