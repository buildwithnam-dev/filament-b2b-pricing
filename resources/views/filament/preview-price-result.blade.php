@use('BuildWithNam\B2BPricing\Support\MoneyFormatter')

<div class="space-y-4 text-sm">
    <div class="grid grid-cols-2 gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <div>
            <div class="text-xs text-gray-500">{{ __('b2b-pricing::b2b-pricing.preview.result.unit_price') }}</div>
            <div class="text-base font-semibold">{{ MoneyFormatter::format($result->unitPrice, $result->currency) }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">{{ __('b2b-pricing::b2b-pricing.preview.result.line_total') }}</div>
            <div class="text-base font-semibold">{{ MoneyFormatter::format($result->lineTotal, $result->currency) }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">{{ __('b2b-pricing::b2b-pricing.preview.result.source') }}</div>
            <div>{{ $result->source->label() }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">{{ __('b2b-pricing::b2b-pricing.preview.result.price_list') }}</div>
            <div>{{ $result->priceList?->code ?? __('b2b-pricing::b2b-pricing.preview.result.none') }}</div>
        </div>
        <div>
            <div class="text-xs text-gray-500">{{ __('b2b-pricing::b2b-pricing.preview.result.tier') }}</div>
            <div>
                @if ($result->tier !== null)
                    {{ __('b2b-pricing::b2b-pricing.preview.result.tier_label', ['min_qty' => $result->tier->min_qty]) }}
                @else
                    {{ __('b2b-pricing::b2b-pricing.preview.result.none') }}
                @endif
            </div>
        </div>
        <div>
            <div class="text-xs text-gray-500">{{ __('b2b-pricing::b2b-pricing.preview.result.violations') }}</div>
            <div>
                @if ($result->violations !== [])
                    {{ implode(', ', array_map(fn ($v) => $v->label(), $result->violations)) }}
                @else
                    {{ __('b2b-pricing::b2b-pricing.preview.result.none') }}
                @endif
            </div>
        </div>
    </div>

    <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800">
        <div class="mb-1 text-xs font-medium text-gray-500">{{ __('b2b-pricing::b2b-pricing.preview.result.explain') }}</div>
        <ul class="list-disc space-y-1 pl-4 font-mono text-xs">
            @foreach ($result->explain() as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
    </div>
</div>
