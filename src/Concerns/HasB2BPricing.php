<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Concerns;

use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Models\CustomerGroupMember;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasB2BPricing
{
    /**
     * @return MorphOne<CustomerGroupMember, $this>
     */
    public function customerGroupMembership(): MorphOne
    {
        return $this->morphOne(PackageModels::customerGroupMember(), 'customer');
    }

    public function customerGroup(): ?CustomerGroup
    {
        /** @var CustomerGroupMember|null $membership */
        $membership = $this->customerGroupMembership;

        return $membership?->customerGroup;
    }

    public function assignToCustomerGroup(CustomerGroup|int|null $group): void
    {
        if ($group === null) {
            $this->customerGroupMembership()->delete();
            $this->unsetRelation('customerGroupMembership');

            return;
        }

        $groupId = $group instanceof CustomerGroup ? $group->getKey() : $group;

        PackageModels::customerGroupMember()::query()->updateOrCreate(
            [
                'customer_type' => $this->getMorphClass(),
                'customer_id' => $this->getKey(),
            ],
            [
                'customer_group_id' => $groupId,
            ],
        );

        $this->unsetRelation('customerGroupMembership');
    }

    /**
     * @return MorphMany<PriceList, $this>
     */
    public function priceLists(): MorphMany
    {
        return $this->morphMany(PackageModels::priceList(), 'customer');
    }
}
