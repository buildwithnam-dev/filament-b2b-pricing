<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\RelationManagers;

use BuildWithNam\B2BPricing\Filament\Support\MorphConfig;
use BuildWithNam\B2BPricing\Models\CustomerGroupMember;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\MorphToSelect;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        $title = __('b2b-pricing::b2b-pricing.resources.customer_group.members.title');

        return is_string($title) ? $title : 'Members';
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('customer_label')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.members.customer'))
                    ->state(fn (CustomerGroupMember $record): string => MorphConfig::labelFor($record->customer)),

                TextColumn::make('customer_type')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.members.customer_type'))
                    ->formatStateUsing(fn (?string $state): string => MorphConfig::typeLabelFor('b2b-pricing.customers', $state))
                    ->badge(),
            ])
            ->headerActions([
                Action::make('attach')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.members.attach'))
                    ->modalDescription(__('b2b-pricing::b2b-pricing.resources.customer_group.members.attach_description'))
                    ->model(PackageModels::customerGroupMember())
                    ->schema([
                        MorphToSelect::make('customer')
                            ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.members.customer'))
                            ->types(MorphConfig::customerTypes())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $memberModel = PackageModels::customerGroupMember();
                        $memberModel::query()->updateOrCreate(
                            [
                                'customer_type' => $data['customer_type'],
                                'customer_id' => $data['customer_id'],
                            ],
                            [
                                'customer_group_id' => $this->getOwnerRecord()->getKey(),
                            ],
                        );

                        $message = __('b2b-pricing::b2b-pricing.resources.customer_group.members.attached_notification');

                        Notification::make()
                            ->success()
                            ->title(is_string($message) ? $message : 'Customer attached.')
                            ->send();
                    }),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.members.detach')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
