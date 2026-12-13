<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use BuildWithNam\B2BPricing\B2BPricingServiceProvider;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Customer;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Product;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\User;
use BuildWithNam\B2BPricing\Tests\Fixtures\Models\Variant;
use BuildWithNam\B2BPricing\Tests\Fixtures\Providers\TestPanelProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ActionsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            FilamentServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            LivewireServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            SupportServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            TestPanelProvider::class,
            B2BPricingServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        config()->set('auth.providers.users.model', User::class);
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
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Fixtures/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
