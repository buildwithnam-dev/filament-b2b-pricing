<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament;

use BuildWithNam\B2BPricing\Filament\Resources\CustomerGroupResource;
use BuildWithNam\B2BPricing\Filament\Resources\PriceListResource;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;

final class B2BPricingPlugin implements Plugin
{
    protected string|Closure|null $navigationGroup = null;

    protected ?int $navigationSort = 50;

    protected bool $hasCustomerGroups = true;

    protected bool $hasPriceLists = true;

    protected ?Closure $authorizeUsing = null;

    public static function make(): static
    {
        return app(self::class);
    }

    public static function get(): static
    {
        $id = app(self::class)->getId();

        if (filament()->hasPlugin($id)) {
            /** @var static $plugin */
            $plugin = filament($id);

            return $plugin;
        }

        return app(self::class);
    }

    public function getId(): string
    {
        return 'b2b-pricing';
    }

    public function navigationGroup(string|Closure|null $group): static
    {
        $this->navigationGroup = $group;

        return $this;
    }

    public function getNavigationGroup(): string
    {
        if ($this->navigationGroup instanceof Closure) {
            $resolved = ($this->navigationGroup)();

            return is_string($resolved) ? $resolved : $this->defaultNavigationGroup();
        }

        return $this->navigationGroup ?? $this->defaultNavigationGroup();
    }

    public function navigationSort(?int $sort): static
    {
        $this->navigationSort = $sort;

        return $this;
    }

    public function getNavigationSort(): ?int
    {
        return $this->navigationSort;
    }

    public function customerGroups(bool $condition = true): static
    {
        $this->hasCustomerGroups = $condition;

        return $this;
    }

    public function priceLists(bool $condition = true): static
    {
        $this->hasPriceLists = $condition;

        return $this;
    }

    public function authorizeUsing(?Closure $callback): static
    {
        $this->authorizeUsing = $callback;

        return $this;
    }

    public function isAuthorized(?Authenticatable $user): bool
    {
        if ($this->authorizeUsing !== null) {
            return (bool) ($this->authorizeUsing)($user);
        }

        return true;
    }

    public function register(Panel $panel): void
    {
        $resources = [];

        if ($this->hasCustomerGroups) {
            $resources[] = CustomerGroupResource::class;
        }

        if ($this->hasPriceLists) {
            $resources[] = PriceListResource::class;
        }

        $panel->resources($resources);
    }

    public function boot(Panel $panel): void {}

    private function defaultNavigationGroup(): string
    {
        $label = __('b2b-pricing::b2b-pricing.navigation.group');

        return is_string($label) ? $label : 'B2B Pricing';
    }
}
