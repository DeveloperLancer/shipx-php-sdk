<?php

declare(strict_types=1);

namespace DevLancer\ShipX\ValueObject;

use DevLancer\ShipX\Validation\RequestValidator;
use Stringable;

/** Point / locker name (e.g. KRA012, POP-WAW364). */
final class PointName implements Stringable
{
    public readonly string $value;

    public function __construct(string $value)
    {
        $normalized = trim($value);
        RequestValidator::nonEmptyString($normalized, 'PointName', 64);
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
