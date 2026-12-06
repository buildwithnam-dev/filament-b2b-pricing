<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Tests\Fixtures\Models;

use BuildWithNam\B2BPricing\Concerns\HasB2BPricing;
use BuildWithNam\B2BPricing\Contracts\B2BCustomer;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 */
final class UuidCustomer extends Model implements B2BCustomer
{
    use HasB2BPricing;
    use HasUuids;

    protected $guarded = [];

    public function getB2BCustomerLabel(): string
    {
        return $this->name;
    }
}
