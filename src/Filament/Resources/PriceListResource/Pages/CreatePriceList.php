<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages;

use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePriceList extends CreateRecord
{
    protected static string $resource = PriceListResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return PriceListResource::sanitizeTargetData($data);
    }
}
