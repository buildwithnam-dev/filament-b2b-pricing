<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Models;

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property int $price_list_id
 * @property string $priceable_type
 * @property int|string $priceable_id
 * @property AdjustmentType $adjustment_type
 * @property int $value
 * @property int|null $min_qty
 * @property int|null $qty_step
 * @property-read PriceList $priceList
 * @property-read Model|null $priceable
 */
class PriceListItem extends Model
{
    protected $fillable = [
        'price_list_id',
        'priceable_type',
        'priceable_id',
        'adjustment_type',
        'value',
        'min_qty',
        'qty_step',
    ];

    public function getTable(): string
    {
        /** @var string $table */
        $table = config('b2b-pricing.tables.price_list_items', 'b2b_price_list_items');

        return $table;
    }

    protected function casts(): array
    {
        return [
            'price_list_id' => 'integer',
            'adjustment_type' => AdjustmentType::class,
            'value' => 'integer',
            'min_qty' => 'integer',
            'qty_step' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<PriceList, $this>
     */
    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PackageModels::priceList(), 'price_list_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function priceable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<PriceListItemTier, $this>
     */
    public function tiers(): HasMany
    {
        return $this->hasMany(PackageModels::priceListItemTier(), 'price_list_item_id')->orderBy('min_qty');
    }

    protected static function booted(): void
    {
        static::saving(function (PriceListItem $item): void {
            if ($item->min_qty !== null && $item->min_qty < 1) {
                throw ValidationException::withMessages([
                    'min_qty' => __('b2b-pricing::b2b-pricing.validation.item.min_qty'),
                ]);
            }

            if ($item->qty_step !== null && $item->qty_step < 1) {
                throw ValidationException::withMessages([
                    'qty_step' => __('b2b-pricing::b2b-pricing.validation.item.qty_step'),
                ]);
            }

            if ($item->adjustment_type === AdjustmentType::PercentOff) {
                if ($item->value < 0 || $item->value > 10000) {
                    throw ValidationException::withMessages([
                        'value' => __('b2b-pricing::b2b-pricing.validation.item.percent_out_of_range'),
                    ]);
                }
            } elseif ($item->value < 0) {
                throw ValidationException::withMessages([
                    'value' => __('b2b-pricing::b2b-pricing.validation.item.negative_value'),
                ]);
            }

            if ($item->adjustment_type->isCurrencyBound()) {
                /** @var PriceList|null $list */
                $list = $item->priceList()->withTrashed()->first();

                if ($list !== null && $list->currency === null) {
                    throw ValidationException::withMessages([
                        'adjustment_type' => __('b2b-pricing::b2b-pricing.validation.item.currency_agnostic_bound_type'),
                    ]);
                }
            }
        });
    }
}
