<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Concerns;

use BuildWithNam\B2BPricing\Filament\B2BPricingPlugin;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

trait AuthorizesWithPlugin
{
    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (Gate::getPolicyFor(static::getModel()) !== null) {
            return parent::getAuthorizationResponse($action, $record);
        }

        return B2BPricingPlugin::get()->isAuthorized(Filament::auth()->user())
            ? Response::allow()
            : Response::deny();
    }
}
