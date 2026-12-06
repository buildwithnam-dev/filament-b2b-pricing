<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Models;

use BuildWithNam\B2BPricing\Support\PackageModels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int $customer_group_id
 * @property string $customer_type
 * @property int|string $customer_id
 * @property-read CustomerGroup $customerGroup
 * @property-read Model|null $customer
 */
class CustomerGroupMember extends Model
{
    protected $fillable = [
        'customer_group_id',
        'customer_type',
        'customer_id',
    ];

    public function getTable(): string
    {
        /** @var string $table */
        $table = config('b2b-pricing.tables.customer_group_members', 'b2b_customer_group_members');

        return $table;
    }

    protected function casts(): array
    {
        return [
            'customer_group_id' => 'integer',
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
}
