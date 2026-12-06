<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Models;

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;
use BuildWithNam\B2BPricing\Support\PackageModels;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property PriceListScope $scope
 * @property int|null $customer_group_id
 * @property string|null $customer_type
 * @property int|string|null $customer_id
 * @property string|null $currency
 * @property int $priority
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 * @property string|null $description
 * @property-read string $status
 * @property-read CustomerGroup|null $customerGroup
 * @property-read Model|null $customer
 */
class PriceList extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'priority' => 0,
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'code',
        'scope',
        'customer_group_id',
        'customer_type',
        'customer_id',
        'currency',
        'priority',
        'starts_at',
        'ends_at',
        'is_active',
        'description',
    ];

    public function getTable(): string
    {
        /** @var string $table */
        $table = config('b2b-pricing.tables.price_lists', 'b2b_price_lists');

        return $table;
    }

    protected function casts(): array
    {
        return [
            'scope' => PriceListScope::class,
            'customer_group_id' => 'integer',
            'priority' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CustomerGroup, $this>
     */
    public function customerGroup(): BelongsTo
    {
        return $this->belongsTo(PackageModels::customerGroup(), 'customer_group_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function customer(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany<PriceListItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(PackageModels::priceListItem(), 'price_list_id');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeValidAt(Builder $query, CarbonInterface $at): Builder
    {
        return $query
            ->where(fn (Builder $q): Builder => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
            ->where(fn (Builder $q): Builder => $q->whereNull('ends_at')->orWhere('ends_at', '>', $at));
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForCurrency(Builder $query, ?string $currency): Builder
    {
        if ($currency === null) {
            return $query->whereNull('currency');
        }

        $normalized = strtoupper($currency);

        return $query->where(fn (Builder $q): Builder => $q->whereNull('currency')->orWhere('currency', $normalized));
    }

    public function getStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'inactive';
        }

        $now = now();

        if ($this->starts_at !== null && $this->starts_at->gt($now)) {
            return 'scheduled';
        }

        if ($this->ends_at !== null && $this->ends_at->lte($now)) {
            return 'expired';
        }

        return 'active';
    }

    public function statusLabel(): string
    {
        $label = __("b2b-pricing::b2b-pricing.statuses.{$this->status}");

        return is_string($label) ? $label : $this->status;
    }

    protected static function booted(): void
    {
        static::saving(function (PriceList $list): void {
            if ($list->currency !== null) {
                $list->currency = $list->currency === '' ? null : strtoupper($list->currency);
            }

            $list->validateScopeTargets();
            $list->validateDates();
            $list->validateCurrencyChange();
        });

        static::deleting(function (PriceList $list): void {
            if ($list->isForceDeleting()) {
                return;
            }

            $suffix = "__deleted_{$list->getKey()}";

            if (str_ends_with($list->code, $suffix)) {
                return;
            }

            $maxBaseLength = max(0, 60 - mb_strlen($suffix, 'UTF-8'));
            $list->code = mb_substr($list->code, 0, $maxBaseLength, 'UTF-8').$suffix;
            $list->saveQuietly();
        });

        static::restoring(function (PriceList $list): void {
            $suffix = "__deleted_{$list->getKey()}";

            if (! str_ends_with($list->code, $suffix) || mb_strlen($list->code, 'UTF-8') === 60) {
                return;
            }

            $originalCode = mb_substr($list->code, 0, -mb_strlen($suffix, 'UTF-8'), 'UTF-8');

            $isTaken = static::withTrashed()
                ->where('code', $originalCode)
                ->whereKeyNot($list->getKey())
                ->exists();

            if (! $isTaken) {
                $list->code = $originalCode;
            }
        });
    }

    private function validateScopeTargets(): void
    {
        if (! isset($this->scope)) {
            throw ValidationException::withMessages([
                'scope' => __('b2b-pricing::b2b-pricing.validation.price_list.scope_required'),
            ]);
        }

        $hasGroup = $this->customer_group_id !== null;
        $hasAnyCustomer = filled($this->customer_type) || filled($this->customer_id);
        $hasFullCustomer = filled($this->customer_type) && filled($this->customer_id);

        match ($this->scope) {
            PriceListScope::Group => $this->ensureGroupScope($hasGroup, $hasAnyCustomer),
            PriceListScope::Customer => $this->ensureCustomerScope($hasGroup, $hasFullCustomer),
            PriceListScope::All => $this->ensureAllScope($hasGroup, $hasAnyCustomer),
        };
    }

    private function ensureGroupScope(bool $hasGroup, bool $hasCustomer): void
    {
        if (! $hasGroup) {
            throw ValidationException::withMessages([
                'customer_group_id' => __('b2b-pricing::b2b-pricing.validation.price_list.group_required'),
            ]);
        }

        if ($hasCustomer) {
            throw ValidationException::withMessages([
                'customer_id' => __('b2b-pricing::b2b-pricing.validation.price_list.customer_not_allowed'),
            ]);
        }
    }

    private function ensureCustomerScope(bool $hasGroup, bool $hasCustomer): void
    {
        if (! $hasCustomer) {
            throw ValidationException::withMessages([
                'customer_id' => __('b2b-pricing::b2b-pricing.validation.price_list.customer_required'),
            ]);
        }

        if ($hasGroup) {
            throw ValidationException::withMessages([
                'customer_group_id' => __('b2b-pricing::b2b-pricing.validation.price_list.group_not_allowed'),
            ]);
        }
    }

    private function ensureAllScope(bool $hasGroup, bool $hasCustomer): void
    {
        if ($hasGroup || $hasCustomer) {
            throw ValidationException::withMessages([
                'scope' => __('b2b-pricing::b2b-pricing.validation.price_list.targets_not_allowed'),
            ]);
        }
    }

    private function validateDates(): void
    {
        if ($this->starts_at !== null && $this->ends_at !== null && $this->ends_at->lte($this->starts_at)) {
            throw ValidationException::withMessages([
                'ends_at' => __('b2b-pricing::b2b-pricing.validation.price_list.ends_before_starts'),
            ]);
        }
    }

    private function validateCurrencyChange(): void
    {
        if (! $this->exists || $this->currency !== null || ! $this->isDirty('currency')) {
            return;
        }

        $boundTypes = [AdjustmentType::Fixed->value, AdjustmentType::AmountOff->value];

        $hasBoundItems = $this->items()
            ->whereIn('adjustment_type', $boundTypes)
            ->exists();

        $hasBoundTiers = $this->items()
            ->whereHas('tiers', fn (Builder $q): Builder => $q->whereIn('adjustment_type', $boundTypes))
            ->exists();

        if ($hasBoundItems || $hasBoundTiers) {
            throw ValidationException::withMessages([
                'currency' => __('b2b-pricing::b2b-pricing.validation.price_list.currency_null_with_bound_rows'),
            ]);
        }
    }
}
