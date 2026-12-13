<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Resources\PriceListResource\RelationManagers;

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Filament\Support\EnumPresenter;
use BuildWithNam\B2BPricing\Filament\Support\MorphConfig;
use BuildWithNam\B2BPricing\Models\PriceList;
use BuildWithNam\B2BPricing\Models\PriceListItem;
use BuildWithNam\B2BPricing\Support\AmountParser;
use BuildWithNam\B2BPricing\Support\MoneyFormatter;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        $title = __('b2b-pricing::b2b-pricing.resources.price_list.items.title');

        return is_string($title) ? $title : 'Price list items';
    }

    public function form(Schema $schema): Schema
    {
        $list = $this->getPriceList();
        $currency = $list->currency;
        $exponent = MoneyFormatter::exponent($currency);

        return $schema->components([
            MorphToSelect::make('priceable')
                ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.priceable'))
                ->types(MorphConfig::priceableTypes())
                ->searchable()
                ->required()
                ->disabledOn('edit')
                ->columnSpanFull(),

            $this->makeAdjustmentTypeSelect($currency)
                ->default(AdjustmentType::PercentOff->value),

            $this->makeValueInput($currency, $exponent),

            TextInput::make('min_qty')
                ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.min_qty'))
                ->integer()
                ->minValue(1)
                ->nullable(),

            TextInput::make('qty_step')
                ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.qty_step'))
                ->integer()
                ->minValue(1)
                ->nullable(),

            Repeater::make('tiers')
                ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.tiers'))
                ->relationship('tiers')
                ->schema([
                    TextInput::make('min_qty')
                        ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.tier_min_qty'))
                        ->integer()
                        ->minValue(2)
                        ->required()
                        ->distinct(),

                    $this->makeAdjustmentTypeSelect($currency)
                        ->default(AdjustmentType::PercentOff->value),

                    $this->makeValueInput($currency, $exponent),
                ])
                ->columns(3)
                ->defaultItems(0)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        $currency = $this->getPriceList()->currency;

        return $table
            ->columns([
                TextColumn::make('priceable_label')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.priceable'))
                    ->state(fn (PriceListItem $record): string => MorphConfig::labelFor($record->priceable)),

                TextColumn::make('adjustment_type')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.adjustment_type'))
                    ->badge()
                    ->formatStateUsing(fn (AdjustmentType $state): string => $state->label())
                    ->color(fn (AdjustmentType $state): string => EnumPresenter::adjustmentColor($state)),

                TextColumn::make('adjustment_display')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.adjustment'))
                    ->state(fn (PriceListItem $record): string => self::formatAdjustment($record, $currency)),

                TextColumn::make('min_qty')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.min_qty'))
                    ->placeholder('1'),

                TextColumn::make('qty_step')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.qty_step'))
                    ->placeholder('1'),

                TextColumn::make('tiers_count')
                    ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.tiers_count'))
                    ->counts('tiers'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private function getPriceList(): PriceList
    {
        /** @var PriceList $owner */
        $owner = $this->getOwnerRecord();

        return $owner;
    }

    private function makeAdjustmentTypeSelect(?string $currency): Select
    {
        $cases = $currency === null
            ? [AdjustmentType::PercentOff]
            : AdjustmentType::cases();

        return Select::make('adjustment_type')
            ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.adjustment_type'))
            ->options(EnumPresenter::options($cases))
            ->required()
            ->live();
    }

    private function makeValueInput(?string $currency, int $exponent): TextInput
    {
        return TextInput::make('value')
            ->label(__('b2b-pricing::b2b-pricing.resources.price_list.items.value'))
            ->required()
            ->rule(function (Get $get) use ($exponent): Closure {
                return function (string $attribute, mixed $value, Closure $fail) use ($get, $exponent): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $raw = is_scalar($value) ? (string) $value : '';
                    $isPercent = self::isPercent($get('adjustment_type'));
                    $parsed = $isPercent
                        ? AmountParser::percentToBasisPoints($raw)
                        : AmountParser::toMinorUnits($raw, $exponent);

                    if ($parsed === null) {
                        $message = $isPercent
                            ? __('b2b-pricing::b2b-pricing.validation.item.invalid_percent')
                            : __('b2b-pricing::b2b-pricing.validation.item.invalid_amount', ['decimals' => $exponent]);

                        $fail(is_string($message) ? $message : 'Invalid value.');

                        return;
                    }

                    if ($parsed < 0) {
                        $message = __('b2b-pricing::b2b-pricing.validation.item.negative_value');
                        $fail(is_string($message) ? $message : 'Value must be zero or greater.');

                        return;
                    }

                    if ($isPercent && $parsed > 10000) {
                        $message = __('b2b-pricing::b2b-pricing.validation.item.percent_out_of_range');
                        $fail(is_string($message) ? $message : 'Percent must be between 0 and 100.');
                    }
                };
            })
            ->helperText(function (Get $get) use ($currency): string {
                if (self::isPercent($get('adjustment_type'))) {
                    $text = __('b2b-pricing::b2b-pricing.resources.price_list.items.value_percent_helper');

                    return is_string($text) ? $text : '';
                }

                $text = __('b2b-pricing::b2b-pricing.resources.price_list.items.value_money_helper', [
                    'currency' => $currency ?? '',
                ]);

                return is_string($text) ? $text : '';
            })
            ->formatStateUsing(function (mixed $state, Get $get) use ($exponent): ?string {
                if ($state === null || $state === '') {
                    return null;
                }

                if (is_int($state) || (is_string($state) && ctype_digit($state))) {
                    return self::isPercent($get('adjustment_type'))
                        ? AmountParser::basisPointsToPercent($state)
                        : AmountParser::fromMinorUnits($state, $exponent);
                }

                return is_scalar($state) ? (string) $state : null;
            })
            ->dehydrateStateUsing(function (mixed $state, Get $get) use ($exponent): ?int {
                if ($state === null || $state === '') {
                    return null;
                }

                $raw = is_scalar($state) ? (string) $state : null;

                return self::isPercent($get('adjustment_type'))
                    ? AmountParser::percentToBasisPoints($raw)
                    : AmountParser::toMinorUnits($raw, $exponent);
            });
    }

    private static function isPercent(mixed $type): bool
    {
        if ($type instanceof AdjustmentType) {
            return $type === AdjustmentType::PercentOff;
        }

        return $type === AdjustmentType::PercentOff->value;
    }

    private static function formatAdjustment(PriceListItem $item, ?string $currency): string
    {
        $key = match ($item->adjustment_type) {
            AdjustmentType::Fixed => 'b2b-pricing::b2b-pricing.resources.price_list.items.fixed_display',
            AdjustmentType::PercentOff => 'b2b-pricing::b2b-pricing.resources.price_list.items.percent_off_display',
            AdjustmentType::AmountOff => 'b2b-pricing::b2b-pricing.resources.price_list.items.amount_off_display',
        };

        $params = $item->adjustment_type === AdjustmentType::PercentOff
            ? ['percent' => AmountParser::basisPointsToPercent($item->value) ?? '0.00']
            : ['amount' => MoneyFormatter::format($item->value, $currency)];

        $formatted = __($key, $params);

        return is_string($formatted) ? $formatted : '';
    }
}
