<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Models;

use BuildWithNam\B2BPricing\Support\PackageModels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $is_default
 * @property int $sort
 */
class CustomerGroup extends Model
{
    protected $attributes = [
        'is_default' => false,
        'sort' => 0,
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_default',
        'sort',
    ];

    public function getTable(): string
    {
        /** @var string $table */
        $table = config('b2b-pricing.tables.customer_groups', 'b2b_customer_groups');

        return $table;
    }

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        if (! $this->is_default) {
            return parent::save($options);
        }

        return DB::transaction(function () use ($options): bool {
            static::query()
                ->when($this->exists, fn ($query) => $query->whereKeyNot($this->getKey()))
                ->where('is_default', true)
                ->update(['is_default' => false]);

            return parent::save($options);
        });
    }

    /**
     * @return HasMany<CustomerGroupMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(PackageModels::customerGroupMember(), 'customer_group_id');
    }

    /**
     * @return HasMany<PriceList, $this>
     */
    public function priceLists(): HasMany
    {
        return $this->hasMany(PackageModels::priceList(), 'customer_group_id');
    }

    protected static function booted(): void
    {
        static::saving(function (CustomerGroup $group): void {
            if (blank($group->slug)) {
                $group->slug = self::generateUniqueSlug($group);
            }
        });

        static::deleting(function (CustomerGroup $group): void {
            if ($group->priceLists()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'price_lists' => __('b2b-pricing::b2b-pricing.validation.customer_group.has_price_lists'),
                ]);
            }
        });
    }

    private static function generateUniqueSlug(self $group): string
    {
        $base = Str::slug($group->name);
        $base = $base !== '' ? substr($base, 0, 120) : 'group';
        $candidate = $base;
        $counter = 2;

        while (static::query()
            ->when($group->exists, fn ($query) => $query->whereKeyNot($group->getKey()))
            ->where('slug', $candidate)
            ->exists()) {
            $suffix = "-{$counter}";
            $candidate = substr($base, 0, 120 - strlen($suffix)).$suffix;
            $counter++;
        }

        return $candidate;
    }
}
