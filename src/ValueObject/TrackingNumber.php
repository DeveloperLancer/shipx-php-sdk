<?php

declare(strict_types=1);

namespace DevLancer\ShipX\ValueObject;

use DevLancer\ShipX\Validation\RequestValidator;
use Stringable;

/** Shipment tracking number (parcel number). */
final class TrackingNumber implements Stringable
{
    public readonly string $value;

    public function __construct(string $value)
    {
        $normalized = trim($value);
        RequestValidator::nonEmptyString($normalized, 'TrackingNumber', 64);
        $this->value = $normalized;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
