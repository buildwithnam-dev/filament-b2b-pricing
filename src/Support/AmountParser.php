<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Support;

final class AmountParser
{
    public static function toMinorUnits(string|int|null $input, int $exponent): ?int
    {
        if ($input === null) {
            return null;
        }

        $raw = trim((string) $input);

        if ($raw === '') {
            return null;
        }

        if (preg_match('/^(-?)(\d+|\d{1,3}(?:,\d{3})+)(?:\.(\d+))?$/', $raw, $matches) !== 1) {
            return null;
        }

        $sign = $matches[1];
        $whole = str_replace(',', '', $matches[2]);
        $fraction = $matches[3] ?? '';

        if ($exponent <= 0) {
            if ($fraction !== '') {
                return null;
            }

            $int = (int) $whole;

            return $sign === '-' ? -$int : $int;
        }

        if (strlen($fraction) > $exponent) {
            return null;
        }

        $fractionPadded = str_pad($fraction, $exponent, '0', STR_PAD_RIGHT);
        $int = (int) ($whole.$fractionPadded);

        return $sign === '-' ? -$int : $int;
    }

    public static function fromMinorUnits(int|string|null $minorUnits, int $exponent): ?string
    {
        if ($minorUnits === null || $minorUnits === '') {
            return null;
        }

        $value = (int) $minorUnits;

        if ($exponent <= 0) {
            return (string) $value;
        }

        $sign = $value < 0 ? '-' : '';
        $digits = str_pad((string) abs($value), $exponent + 1, '0', STR_PAD_LEFT);
        $whole = substr($digits, 0, -$exponent);
        $fraction = substr($digits, -$exponent);

        return "{$sign}{$whole}.{$fraction}";
    }

    public static function percentToBasisPoints(string|int|null $input): ?int
    {
        return self::toMinorUnits($input, 2);
    }

    public static function basisPointsToPercent(int|string|null $basisPoints): ?string
    {
        return self::fromMinorUnits($basisPoints, 2);
    }
}
