<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Tests\Fixtures\Factories;

use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Variant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Variant>
 */
final class VariantFactory extends Factory
{
    protected $model = Variant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'sku' => strtoupper(fake()->bothify('VAR-####')),
            'price' => fake()->numberBetween(100, 10000),
        ];
    }
}
