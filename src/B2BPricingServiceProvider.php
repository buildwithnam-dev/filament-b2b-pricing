<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing;

use BuildWithNam\B2BPricing\Contracts\ResolutionStrategy;
use BuildWithNam\B2BPricing\Pricing\CandidateLoader;
use BuildWithNam\B2BPricing\Pricing\PriceResolver;
use BuildWithNam\B2BPricing\Pricing\Strategies\SpecificityStrategy;
use InvalidArgumentException;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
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
            ->discoversMigrations()
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->endWith(function (InstallCommand $command): void {
                        $command->newLine();
                        $command->info(self::trans('b2b-pricing::b2b-pricing.install.next_steps'));
                        $command->line(self::trans('b2b-pricing::b2b-pricing.install.step_contracts'));
                        $command->line(self::trans('b2b-pricing::b2b-pricing.install.step_config'));
                        $command->line(self::trans('b2b-pricing::b2b-pricing.install.step_plugin'));
                    });
            });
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

    private static function trans(string $key): string
    {
        $value = __($key);

        return is_string($value) ? $value : $key;
    }
}
