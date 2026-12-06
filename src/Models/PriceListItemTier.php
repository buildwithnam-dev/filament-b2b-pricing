<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Models;

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $price_list_item_id
 * @property int $min_qty
 * @property AdjustmentType $adjustment_type
 * @property int $value
 * @property-read PriceListItem $priceListItem
 */
class PriceListItemTier extends Model
{
    protected $fillable = [
        'price_list_item_id',
        'min_qty',
        'adjustment_type',
        'value',
    ];

    public function getTable(): string
    {
        /** @var string $table */
        $table = config('b2b-pricing.tables.price_list_item_tiers', 'b2b_price_list_item_tiers');

        return $table;
    }

    protected function casts(): array
    {
        return [
            'price_list_item_id' => 'integer',
            'min_qty' => 'integer',
            'adjustment_type' => AdjustmentType::class,
            'value' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PriceListItem, $this>
     */
    public function priceListItem(): BelongsTo
    {
        return $this->belongsTo(PackageModels::priceListItem(), 'price_list_item_id');
    }

    protected static function booted(): void
    {
        static::saving(function (PriceListItemTier $tier): void {
            if ($tier->min_qty < 2) {
                throw ValidationException::withMessages([
                    'min_qty' => __('b2b-pricing::b2b-pricing.validation.tier.min_qty'),
                ]);
            }

            if ($tier->adjustment_type === AdjustmentType::PercentOff) {
                if ($tier->value < 0 || $tier->value > 10000) {
                    throw ValidationException::withMessages([
                        'value' => __('b2b-pricing::b2b-pricing.validation.item.percent_out_of_range'),
                    ]);
                }
            } elseif ($tier->value < 0) {
                throw ValidationException::withMessages([
                    'value' => __('b2b-pricing::b2b-pricing.validation.item.negative_value'),
                ]);
            }

            if ($tier->adjustment_type->isCurrencyBound()) {
                /** @var PriceListItem|null $item */
                $item = $tier->priceListItem()->first();
                /** @var PriceList|null $list */
                $list = $item?->priceList()->withTrashed()->first();

                if ($list !== null && $list->currency === null) {
                    throw ValidationException::withMessages([
                        'adjustment_type' => __('b2b-pricing::b2b-pricing.validation.item.currency_agnostic_bound_type'),
                    ]);
                }
            }
        });
    }
}
