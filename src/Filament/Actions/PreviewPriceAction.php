<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Actions;

use BuildWithNam\B2BPricing\Contracts\B2BCustomer;
use BuildWithNam\B2BPricing\Contracts\Priceable;
use BuildWithNam\B2BPricing\Facades\B2BPrice;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource;
use BuildWithNam\B2BPricing\Filament\Support\MorphConfig;
use BuildWithNam\B2BPricing\Pricing\PriceResult;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

class PreviewPriceAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'previewPrice';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('b2b-pricing::b2b-pricing.preview.action_label'))
            ->icon(Heroicon::OutlinedCalculator)
            ->modalHeading(__('b2b-pricing::b2b-pricing.preview.modal_heading'))
            ->modalSubmitActionLabel(__('b2b-pricing::b2b-pricing.preview.submit'))
            ->schema([
                Select::make('customer')
                    ->label(__('b2b-pricing::b2b-pricing.preview.fields.customer'))
                    ->options(fn (): array => MorphConfig::searchEntries('b2b-pricing.customers'))
                    ->getSearchResultsUsing(fn (string $search): array => MorphConfig::searchEntries('b2b-pricing.customers', $search))
                    ->searchable()
                    ->nullable()
                    ->default(fn (?Model $record): ?string => $record instanceof B2BCustomer ? MorphConfig::encodeKey($record) : null),

                Select::make('priceable')
                    ->label(__('b2b-pricing::b2b-pricing.preview.fields.priceable'))
                    ->options(fn (): array => MorphConfig::searchEntries('b2b-pricing.priceables'))
                    ->getSearchResultsUsing(fn (string $search): array => MorphConfig::searchEntries('b2b-pricing.priceables', $search))
                    ->searchable()
                    ->required()
                    ->default(fn (?Model $record): ?string => $record instanceof Priceable ? MorphConfig::encodeKey($record) : null),

                TextInput::make('quantity')
                    ->label(__('b2b-pricing::b2b-pricing.preview.fields.quantity'))
                    ->integer()
                    ->minValue(1)
                    ->default(1)
                    ->required(),

                DateTimePicker::make('at')
                    ->label(__('b2b-pricing::b2b-pricing.preview.fields.at'))
                    ->default(now()),

                Select::make('currency')
                    ->label(__('b2b-pricing::b2b-pricing.preview.fields.currency'))
                    ->options(PriceListResource::currencyOptions())
                    ->placeholder(__('b2b-pricing::b2b-pricing.labels.any_currency'))
                    ->default(config('b2b-pricing.default_currency'))
                    ->nullable(),
            ])
            ->modalContent(function (): ?View {
                $result = request()->attributes->get('b2b_pricing.preview_result');

                if (! $result instanceof PriceResult) {
                    return null;
                }

                /** @var view-string $view */
                $view = 'b2b-pricing::filament.preview-price-result';

                return view($view, ['result' => $result]);
            })
            ->action(function (array $data): void {
                $customer = MorphConfig::resolveModel(is_string($data['customer'] ?? null) ? $data['customer'] : null);
                $priceable = MorphConfig::resolveModel(is_string($data['priceable'] ?? null) ? $data['priceable'] : null);

                if (! $priceable instanceof Priceable) {
                    return;
                }

                $qty = max(1, (int) ($data['quantity'] ?? 1));
                $at = filled($data['at'] ?? null) ? Carbon::parse((string) $data['at']) : now();
                $currency = filled($data['currency'] ?? null) ? (string) $data['currency'] : null;

                $result = B2BPrice::for($customer)
                    ->product($priceable)
                    ->qty($qty)
                    ->at($at)
                    ->currency($currency)
                    ->get();

                request()->attributes->set('b2b_pricing.preview_result', $result);

                $this->halt();
            });
    }
}
