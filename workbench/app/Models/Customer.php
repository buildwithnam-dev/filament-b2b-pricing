<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use BuildWithNam\B2BPricing\Concerns\HasB2BPricing;
use BuildWithNam\B2BPricing\Contracts\B2BCustomer;
use Illuminate\Database\Eloquent\Model;

final class Customer extends Model implements B2BCustomer
{
    use HasB2BPricing;

    protected $guarded = [];

    public function getB2BCustomerLabel(): string
    {
        return (string) $this->getAttribute('name');
    }
}
