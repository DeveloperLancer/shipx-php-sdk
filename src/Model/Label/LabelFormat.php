<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Label;

use DevLancer\ShipX\Exception\InvalidRequestException;
use Stringable;

/** Label download format (wire value is lowercase). */
final class LabelFormat implements Stringable
{
    private const KNOWN = ['pdf', 'zpl', 'epl'];

    private function __construct(public readonly string $value)
    {
    }

    public static function pdf(): self
    {
        return new self('pdf');
    }

    public static function zpl(): self
    {
        return new self('zpl');
    }

    public static function epl(): self
    {
        return new self('epl');
    }

    public static function fromWire(string $value): self
    {
        $normalized = strtolower(trim($value));
        if (!in_array($normalized, self::KNOWN, true)) {
            throw new InvalidRequestException('LabelFormat', 'must be one of: pdf, zpl, epl');
        }

        return new self($normalized);
    }

    public function toWire(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
