<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources;

use BackedEnum;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Filament\B2BPricingPlugin;
use BuildWithNam\B2BPricing\Filament\Concerns\AuthorizesWithPlugin;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\CreatePriceList;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\EditPriceList;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\Pages\ListPriceLists;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\RelationManagers\ItemsRelationManager;
use BuildWithNam\B2BPricing\Filament\Support\EnumPresenter;
use BuildWithNam\B2BPricing\Filament\Support\MorphConfig;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class PriceListResource extends Resource
{
    use AuthorizesWithPlugin;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function getModel(): string
    {
        return PackageModels::priceList();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return B2BPricingPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        $sort = B2BPricingPlugin::get()->getNavigationSort();

        return $sort !== null ? $sort + 1 : null;
    }

    public static function getModelLabel(): string
    {
        $label = __('b2b-pricing::b2b-pricing.resources.price_list.label');

        return is_string($label) ? $label : 'Price list';
    }

    public static function getPluralModelLabel(): string
    {
        $label = __('b2b-pricing::b2b-pricing.resources.price_list.plural');

        return is_string($label) ? $label : 'Price lists';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('b2b-pricing::b2b-pricing.resources.price_list.sections.general'))
                ->schema([
                    TextInput::make('name')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.name'))
                        ->required()
                        ->maxLength(150),

                    TextInput::make('code')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.code'))
                        ->required()
                        ->maxLength(60)
                        ->unique(table: PackageModels::priceList(), column: 'code', ignoreRecord: true),

                    Textarea::make('description')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.description'))
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Section::make(__('b2b-pricing::b2b-pricing.resources.price_list.sections.target'))
                ->schema([
                    Radio::make('scope')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.scope'))
                        ->options(EnumPresenter::options(PriceListScope::cases()))
                        ->default(PriceListScope::All->value)
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, mixed $state): void {
                            if (! self::scopeMatches($state, PriceListScope::Group)) {
                                $set('customer_group_id', null);
                            }

                            if (! self::scopeMatches($state, PriceListScope::Customer)) {
                                $set('customer_type', null);
                                $set('customer_id', null);
                            }
                        }),

                    Select::make('customer_group_id')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.customer_group'))
                        ->relationship('customerGroup', 'name')
                        ->searchable()
                        ->preload()
                        ->visible(fn (Get $get): bool => self::scopeMatches($get('scope'), PriceListScope::Group))
                        ->required(fn (Get $get): bool => self::scopeMatches($get('scope'), PriceListScope::Group)),

                    MorphToSelect::make('customer')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.customer'))
                        ->types(MorphConfig::customerTypes())
                        ->searchable()
                        ->visible(fn (Get $get): bool => self::scopeMatches($get('scope'), PriceListScope::Customer))
                        ->required(fn (Get $get): bool => self::scopeMatches($get('scope'), PriceListScope::Customer)),
                ]),

            Section::make(__('b2b-pricing::b2b-pricing.resources.price_list.sections.rules'))
                ->schema([
                    Select::make('currency')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.currency'))
                        ->options(self::currencyOptions())
                        ->placeholder(__('b2b-pricing::b2b-pricing.labels.any_currency'))
                        ->nullable()
                        ->searchable(),

                    TextInput::make('priority')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.priority'))
                        ->integer()
                        ->default(0)
                        ->required(),

                    Toggle::make('is_active')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.is_active'))
                        ->default(true),

                    DateTimePicker::make('starts_at')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.starts_at'))
                        ->nullable(),

                    DateTimePicker::make('ends_at')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.ends_at'))
                        ->nullable()
                        ->after('starts_at'),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.code'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('scope')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.scope'))
                    ->badge()
                    ->formatStateUsing(fn (PriceListScope $state): string => $state->label())
                    ->color(fn (PriceListScope $state): string => EnumPresenter::scopeColor($state)),

                TextColumn::make('target')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.target'))
                    ->state(fn (PriceList $record): string => self::formatTarget($record)),

                TextColumn::make('currency')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.currency'))
                    ->placeholder(__('b2b-pricing::b2b-pricing.labels.any_currency')),

                TextColumn::make('priority')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.priority'))
                    ->sortable(),

                TextColumn::make('items_count')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.items_count'))
                    ->counts('items'),

                ToggleColumn::make('is_active')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.is_active')),

                TextColumn::make('validity')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.validity'))
                    ->badge()
                    ->state(fn (PriceList $record): string => $record->statusLabel())
                    ->color(fn (PriceList $record): string => EnumPresenter::statusColor($record->status)),
            ])
            ->filters([
                SelectFilter::make('scope')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.scope'))
                    ->options(EnumPresenter::options(PriceListScope::cases())),

                SelectFilter::make('currency')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.currency'))
                    ->options(self::currencyOptions()),

                SelectFilter::make('status')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.fields.validity'))
                    ->options([
                        'active' => __('b2b-pricing::b2b-pricing.statuses.active'),
                        'scheduled' => __('b2b-pricing::b2b-pricing.statuses.scheduled'),
                        'expired' => __('b2b-pricing::b2b-pricing.statuses.expired'),
                        'inactive' => __('b2b-pricing::b2b-pricing.statuses.inactive'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        $now = now();

                        return match ($value) {
                            'active' => $query->where('is_active', true)
                                ->where(fn (Builder $q): Builder => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                                ->where(fn (Builder $q): Builder => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now)),
                            'scheduled' => $query->where('is_active', true)->where('starts_at', '>', $now),
                            'expired' => $query->where('is_active', true)->where('ends_at', '<=', $now),
                            'inactive' => $query->where('is_active', false),
                            default => $query,
                        };
                    }),

                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPriceLists::route('/'),
            'create' => CreatePriceList::route('/create'),
            'edit' => EditPriceList::route('/{record}/edit'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitizeTargetData(array $data): array
    {
        $scope = $data['scope'] ?? null;

        if (! self::scopeMatches($scope, PriceListScope::Group)) {
            $data['customer_group_id'] = null;
        }

        if (! self::scopeMatches($scope, PriceListScope::Customer)) {
            $data['customer_type'] = null;
            $data['customer_id'] = null;
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public static function currencyOptions(): array
    {
        /** @var list<string> $currencies */
        $currencies = config('b2b-pricing.currencies', ['USD', 'EUR', 'GBP']);
        $options = [];

        foreach ($currencies as $currency) {
            $upper = strtoupper($currency);
            $options[$upper] = $upper;
        }

        return $options;
    }

    private static function scopeMatches(mixed $state, PriceListScope $target): bool
    {
        if ($state instanceof PriceListScope) {
            return $state === $target;
        }

        return $state === $target->value;
    }

    private static function formatTarget(PriceList $record): string
    {
        return match ($record->scope) {
            PriceListScope::All => self::translated('b2b-pricing::b2b-pricing.labels.everyone', 'Everyone'),
            PriceListScope::Group => $record->customerGroup->name
                ?? self::translated('b2b-pricing::b2b-pricing.labels.deleted_record', '(deleted)'),
            PriceListScope::Customer => MorphConfig::labelFor($record->customer),
        };
    }

    private static function translated(string $key, string $fallback): string
    {
        $value = __($key);

        return is_string($value) ? $value : $fallback;
    }
}
