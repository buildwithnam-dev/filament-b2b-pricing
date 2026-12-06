<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Tests\Fixtures\Models;

use BuildWithNam\B2BPricing\Tests\Fixtures\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}
