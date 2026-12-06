<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Tests\Fixtures\Models;

use BuildWithNam\B2BPricing\Concerns\HasB2BPricing;
use BuildWithNam\B2BPricing\Contracts\B2BCustomer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 */
final class Customer extends Model implements B2BCustomer
{
    use HasB2BPricing;

    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $guarded = [];

    public function getB2BCustomerLabel(): string
    {
        return $this->name;
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}
