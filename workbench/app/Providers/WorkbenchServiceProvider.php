<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Models\Customer;
use Workbench\App\Models\Product;
use Workbench\App\Models\User;
use Workbench\App\Models\Variant;

final class WorkbenchServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        config()->set('auth.providers.users.model', User::class);
        config()->set('b2b-pricing.default_currency', 'GBP');
        config()->set('b2b-pricing.customers', [
            Customer::class => [
                'label' => 'Customer',
                'title_attribute' => 'name',
                'search' => ['name', 'email'],
            ],
        ]);
        config()->set('b2b-pricing.priceables', [
            Product::class => [
                'label' => 'Product',
                'title_attribute' => 'name',
                'search' => ['name', 'sku'],
            ],
            Variant::class => [
                'label' => 'Variant',
                'title_attribute' => 'name',
                'search' => ['name', 'sku'],
            ],
        ]);

        Relation::enforceMorphMap([
            'user' => User::class,
            'customer' => Customer::class,
            'product' => Product::class,
            'variant' => Variant::class,
        ]);
    }
}
