<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing;

use BuildWithNam\B2BPricing\Contracts\ResolutionStrategy;
use BuildWithNam\B2BPricing\Pricing\CandidateLoader;
use BuildWithNam\B2BPricing\Pricing\PriceResolver;
use BuildWithNam\B2BPricing\Pricing\Strategies\SpecificityStrategy;
use InvalidArgumentException;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class B2BPricingServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('b2b-pricing')
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->discoversMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->bind(ResolutionStrategy::class, function (): ResolutionStrategy {
            /** @var string $strategy */
            $strategy = config('b2b-pricing.strategy', 'specificity');

            return match ($strategy) {
                'specificity' => new SpecificityStrategy,
                default => throw new InvalidArgumentException("Unsupported pricing strategy [{$strategy}]."),
            };
        });

        $this->app->singleton(CandidateLoader::class);
        $this->app->bind(PriceResolver::class);
    }
}
