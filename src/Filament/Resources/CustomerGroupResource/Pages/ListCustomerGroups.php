<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages;

use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomerGroups extends ListRecords
{
    protected static string $resource = CustomerGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
