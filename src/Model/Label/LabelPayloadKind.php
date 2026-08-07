<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Label;

use Stringable;

/** Detected binary payload kind for a downloaded label. */
final class LabelPayloadKind implements Stringable
{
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

    public static function zip(): self
    {
        return new self('zip');
    }

    public static function unknown(): self
    {
        return new self('unknown');
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
