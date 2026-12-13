<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages;

use BuildWithNam\B2BPricing\Filament\Actions\PreviewPriceAction;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPriceLists extends ListRecords
{
    protected static string $resource = PriceListResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewPriceAction::make(),
            CreateAction::make(),
        ];
    }
}
