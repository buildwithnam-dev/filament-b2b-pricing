<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Tests\Fixtures\Models;

use BuildWithNam\B2BPricing\Tests\Fixtures\Factories\VariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Variant extends Model
{
    /** @use HasFactory<VariantFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    protected static function newFactory(): VariantFactory
    {
        return VariantFactory::new();
    }
}
