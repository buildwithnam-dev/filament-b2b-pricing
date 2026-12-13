<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources;

use BackedEnum;
use BuildWithNam\B2BPricing\Filament\B2BPricingPlugin;
use BuildWithNam\B2BPricing\Filament\Concerns\AuthorizesWithPlugin;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages\CreateCustomerGroup;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages\EditCustomerGroup;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\Pages\ListCustomerGroups;
use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource\RelationManagers\MembersRelationManager;
use BuildWithNam\B2BPricing\Models\CustomerGroup;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class CustomerGroupResource extends Resource
{
    use AuthorizesWithPlugin;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function getModel(): string
    {
        return PackageModels::customerGroup();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return B2BPricingPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return B2BPricingPlugin::get()->getNavigationSort();
    }

    public static function getModelLabel(): string
    {
        $label = __('b2b-pricing::b2b-pricing.resources.customer_group.label');

        return is_string($label) ? $label : 'Customer group';
    }

    public static function getPluralModelLabel(): string
    {
        $label = __('b2b-pricing::b2b-pricing.resources.customer_group.plural');

        return is_string($label) ? $label : 'Customer groups';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.name'))
                ->required()
                ->maxLength(120)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Set $set, ?CustomerGroup $record): void {
                    if ($record === null && filled($state)) {
                        $set('slug', Str::slug($state));
                    }
                }),

            TextInput::make('slug')
                ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.slug'))
                ->maxLength(120)
                ->unique(table: PackageModels::customerGroup(), column: 'slug', ignoreRecord: true),

            Textarea::make('description')
                ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.description'))
                ->columnSpanFull(),

            Toggle::make('is_default')
                ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.is_default')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.slug'))
                    ->searchable(),

                IconColumn::make('is_default')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.is_default'))
                    ->boolean(),

                TextColumn::make('members_count')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.members_count'))
                    ->counts('members'),

                TextColumn::make('price_lists_count')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.price_lists_count'))
                    ->counts('priceLists'),

                TextColumn::make('sort')
                    ->label(__('b2b-pricing::b2b-pricing.resources.customer_group.fields.sort'))
                    ->sortable(),
            ])
            ->reorderable('sort')
            ->defaultSort('sort')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, CustomerGroup $record): void {
                        if ($record->priceLists()->withTrashed()->exists()) {
                            $message = __('b2b-pricing::b2b-pricing.validation.customer_group.has_price_lists');

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : 'Cannot delete customer group.')
                                ->send();

                            $action->cancel();
                        }
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MembersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomerGroups::route('/'),
            'create' => CreateCustomerGroup::route('/create'),
            'edit' => EditCustomerGroup::route('/{record}/edit'),
        ];
    }
}
