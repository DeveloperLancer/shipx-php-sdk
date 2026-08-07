<?php

declare(strict_types=1);

namespace DevLancer\ShipX\ValueObject;

use DevLancer\ShipX\Validation\RequestValidator;
use Stringable;

/** Base type for positive integer ShipX identifiers. */
abstract class IntId implements Stringable
{
    final protected function __construct(public readonly int $value)
    {
        RequestValidator::integerMin($value, 1, static::class);
    }

    /** @return static */
    final public static function fromInt(int $value): self
    {
        return new static($value);
    }

    final public function equals(self $other): bool
    {
        return static::class === $other::class && $this->value === $other->value;
    }

    final public function __toString(): string
    {
        return (string) $this->value;
    }
}
