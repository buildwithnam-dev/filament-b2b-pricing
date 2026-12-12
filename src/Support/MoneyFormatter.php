<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Support;

use NumberFormatter;

final class MoneyFormatter
{
    /** @var array<string, int> */
    private const array EXPONENT_MAP = [
        'BIF' => 0,
        'CLP' => 0,
        'DJF' => 0,
        'GNF' => 0,
        'ISK' => 0,
        'JPY' => 0,
        'KMF' => 0,
        'KRW' => 0,
        'PYG' => 0,
        'RWF' => 0,
        'UGX' => 0,
        'VND' => 0,
        'VUV' => 0,
        'XAF' => 0,
        'XOF' => 0,
        'XPF' => 0,
        'BHD' => 3,
        'IQD' => 3,
        'JOD' => 3,
        'KWD' => 3,
        'LYD' => 3,
        'OMR' => 3,
        'TND' => 3,
    ];

    public static function exponent(?string $currency): int
    {
        if ($currency === null) {
            return 2;
        }

        $normalized = strtoupper($currency);

        /** @var array<string, int> $overrides */
        $overrides = config('b2b-pricing.currency_exponents', []);

        if (array_key_exists($normalized, $overrides)) {
            return (int) $overrides[$normalized];
        }

        return self::EXPONENT_MAP[$normalized] ?? 2;
    }

    public static function format(int $amount, ?string $currency = null, ?string $locale = null): string
    {
        $exponent = self::exponent($currency);

        if ($currency === null) {
            return self::formatPlainDecimal($amount, $exponent);
        }

        $normalized = strtoupper($currency);
        $resolvedLocale = $locale ?? app()->getLocale();

        if (extension_loaded('intl') && class_exists(NumberFormatter::class)) {
            $formatter = new NumberFormatter($resolvedLocale, NumberFormatter::CURRENCY);
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $exponent);

            $scale = 10 ** $exponent;
            // Display-only conversion for intl NumberFormatter; never used in pricing math.
            $formatted = $formatter->formatCurrency($amount / $scale, $normalized);

            if (is_string($formatted)) {
                return $formatted;
            }
        }

        return $normalized.' '.self::formatPlainDecimal($amount, $exponent);
    }

    public static function formatBasisPoints(int $basisPoints): string
    {
        $whole = intdiv($basisPoints, 100);
        $fraction = str_pad((string) abs($basisPoints % 100), 2, '0', STR_PAD_LEFT);

        return "{$whole}.{$fraction}%";
    }

    private static function formatPlainDecimal(int $amount, int $exponent): string
    {
        $negative = $amount < 0;
        $abs = abs($amount);

        if ($exponent <= 0) {
            $formatted = number_format($abs);

            return $negative ? "-{$formatted}" : $formatted;
        }

        $scale = 10 ** $exponent;
        $whole = intdiv($abs, $scale);
        $fraction = str_pad((string) ($abs % $scale), $exponent, '0', STR_PAD_LEFT);
        $formatted = number_format($whole).'.'.$fraction;

        return $negative ? "-{$formatted}" : $formatted;
    }
}
