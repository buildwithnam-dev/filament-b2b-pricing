<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Pricing;

use BuildWithNam\B2BPricing\Models\CustomerGroup;

/**
 * @internal
 */
final class CustomerGroupMemo
{
    public bool $resolved = false;

    public ?CustomerGroup $group = null;
}
