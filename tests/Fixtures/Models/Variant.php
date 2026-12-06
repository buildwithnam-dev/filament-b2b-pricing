<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Tests\Fixtures\Models;

use BuildWithNam\B2BPricing\Concerns\InteractsWithB2BPricing;
use BuildWithNam\B2BPricing\Contracts\Priceable;
use BuildWithNam\B2BPricing\Tests\Fixtures\Factories\VariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string|null $sku
 * @property int $price
 */
final class Variant extends Model implements Priceable
{
    /** @use HasFactory<VariantFactory> */
    use HasFactory;

    use InteractsWithB2BPricing;

    protected $guarded = [];

    public function getB2BBasePrice(?string $currency = null): int
    {
        return $this->price;
    }

    public function getB2BLabel(): string
    {
        return $this->name;
    }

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
