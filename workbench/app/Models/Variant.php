<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use BuildWithNam\B2BPricing\Concerns\InteractsWithB2BPricing;
use BuildWithNam\B2BPricing\Contracts\Priceable;
use Illuminate\Database\Eloquent\Model;

final class Variant extends Model implements Priceable
{
    use InteractsWithB2BPricing;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    public function getB2BBasePrice(?string $currency = null): int
    {
        $price = (int) $this->getAttribute('price');

        if ($currency !== null && strtoupper($currency) === 'VND') {
            return $price * 320;
        }

        return $price;
    }

    public function getB2BLabel(): string
    {
        return (string) $this->getAttribute('name');
    }
}
