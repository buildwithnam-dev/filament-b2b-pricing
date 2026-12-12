<?php

declare(strict_types=1);

namespace BuildWithNam\B2BPricing\Exceptions;

use BuildWithNam\B2BPricing\Enums\QuantityViolation;
use BuildWithNam\B2BPricing\Pricing\PriceResult;
use RuntimeException;

final class QuantityViolationException extends RuntimeException
{
    public function __construct(
        public readonly PriceResult $result,
        string $message = '',
    ) {
        parent::__construct($message);
    }

    public static function forResult(PriceResult $result): self
    {
        $labels = array_map(
            static fn (QuantityViolation $violation): string => $violation->label(),
            $result->violations,
        );

        $message = sprintf(
            'Quantity %d is not orderable for "%s": %s (next valid: %d).',
            $result->quantity,
            $result->priceableLabel,
            implode(', ', $labels),
            $result->nextValidQuantity(),
        );

        return new self($result, $message);
    }
}
