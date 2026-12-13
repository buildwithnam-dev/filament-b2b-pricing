<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Filament\Support;

use BuildWithNam\B2BPricing\Enums\AdjustmentType;
use BuildWithNam\B2BPricing\Enums\PriceListScope;

final class EnumPresenter
{
    /**
     * @param  array<int, PriceListScope|AdjustmentType>  $cases
     * @return array<string, string>
     */
    public static function options(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    public static function scopeColor(PriceListScope $scope): string
    {
        return match ($scope) {
            PriceListScope::All => 'gray',
            PriceListScope::Group => 'info',
            PriceListScope::Customer => 'warning',
        };
    }

    public static function adjustmentColor(AdjustmentType $type): string
    {
        return match ($type) {
            AdjustmentType::Fixed => 'primary',
            AdjustmentType::PercentOff => 'success',
            AdjustmentType::AmountOff => 'info',
        };
    }

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'active' => 'success',
            'scheduled' => 'info',
            'expired' => 'warning',
            default => 'gray',
        };
    }
}
