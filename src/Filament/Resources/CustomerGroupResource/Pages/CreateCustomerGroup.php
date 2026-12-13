<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages;

use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomerGroup extends CreateRecord
{
    protected static string $resource = CustomerGroupResource::class;
}
