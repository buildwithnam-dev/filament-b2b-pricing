<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class B2BPricingServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('b2b-pricing')
            ->hasConfigFile()
            ->hasTranslations()
            ->discoversMigrations();
    }
}
