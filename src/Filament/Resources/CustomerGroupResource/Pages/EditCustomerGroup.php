<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages;

use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCustomerGroup extends EditRecord
{
    protected static string $resource = CustomerGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, Model $record): void {
                    /** @var CustomerGroup $record */
                    if ($record->priceLists()->withTrashed()->exists()) {
                        $message = __('b2b-pricing::b2b-pricing.validation.customer_group.has_price_lists');

                        Notification::make()
                            ->danger()
                            ->title(is_string($message) ? $message : 'Cannot delete customer group.')
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
