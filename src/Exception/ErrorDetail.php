<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** One field-level validation error from a ShipX `details` object. */
final class ErrorDetail
{
    /** @param list<string> $codes */
    public function __construct(
        public readonly string $field,
        public readonly array $codes,
    ) {
    }
}
