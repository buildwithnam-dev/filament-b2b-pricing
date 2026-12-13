@use('BuildWithNam\B2BPricing\Support\MoneyFormatter')

<div class="b2bp-preview">
    <div class="b2bp-preview-grid">
        <div>
            <div class="b2bp-preview-label">{{ __('b2b-pricing::b2b-pricing.preview.result.unit_price') }}</div>
            <div class="b2bp-preview-amount">{{ MoneyFormatter::format($result->unitPrice, $result->currency) }}</div>
        </div>
        <div>
            <div class="b2bp-preview-label">{{ __('b2b-pricing::b2b-pricing.preview.result.line_total') }}</div>
            <div class="b2bp-preview-amount">{{ MoneyFormatter::format($result->lineTotal, $result->currency) }}</div>
        </div>
        <div>
            <div class="b2bp-preview-label">{{ __('b2b-pricing::b2b-pricing.preview.result.source') }}</div>
            <div>{{ $result->source->label() }}</div>
        </div>
        <div>
            <div class="b2bp-preview-label">{{ __('b2b-pricing::b2b-pricing.preview.result.price_list') }}</div>
            <div>{{ $result->priceList?->code ?? __('b2b-pricing::b2b-pricing.preview.result.none') }}</div>
        </div>
        <div>
            <div class="b2bp-preview-label">{{ __('b2b-pricing::b2b-pricing.preview.result.tier') }}</div>
            <div>
                @if ($result->tier !== null)
                    {{ __('b2b-pricing::b2b-pricing.preview.result.tier_label', ['min_qty' => $result->tier->min_qty]) }}
                @else
                    {{ __('b2b-pricing::b2b-pricing.preview.result.none') }}
                @endif
            </div>
        </div>
        <div>
            <div class="b2bp-preview-label">{{ __('b2b-pricing::b2b-pricing.preview.result.violations') }}</div>
            <div>
                @if ($result->violations !== [])
                    {{ implode(', ', array_map(fn ($v) => $v->label(), $result->violations)) }}
                @else
                    {{ __('b2b-pricing::b2b-pricing.preview.result.none') }}
                @endif
            </div>
        </div>
    </div>

    <div class="b2bp-preview-explain">
        <div class="b2bp-preview-label">{{ __('b2b-pricing::b2b-pricing.preview.result.explain') }}</div>
        <ul>
            @foreach ($result->explain() as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
    </div>
</div>

<style>
    .b2bp-preview { display: flex; flex-direction: column; gap: 1rem; font-size: 0.875rem; line-height: 1.25rem; }
    .b2bp-preview-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem 1.5rem; padding: 0.875rem 1rem; border: 1px solid var(--gray-200); border-radius: 0.5rem; }
    .b2bp-preview-label { margin-bottom: 0.125rem; font-size: 0.75rem; font-weight: 500; color: var(--gray-500); }
    .b2bp-preview-amount { font-size: 1.125rem; font-weight: 600; }
    .b2bp-preview-explain { padding: 0.875rem 1rem; border-radius: 0.5rem; background: var(--gray-50); }
    .b2bp-preview-explain ul { margin: 0; padding-left: 1.125rem; list-style: disc; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.75rem; line-height: 1.25rem; }
    .dark .b2bp-preview-grid { border-color: var(--gray-700); }
    .dark .b2bp-preview-label { color: var(--gray-400); }
    .dark .b2bp-preview-explain { background: var(--gray-800); }
</style>
