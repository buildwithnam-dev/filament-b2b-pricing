<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages;

use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPriceList extends EditRecord
{
    protected static string $resource = PriceListResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return PriceListResource::sanitizeTargetData($data);
    }
}
