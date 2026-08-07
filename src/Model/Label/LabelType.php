<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Label;

use DevLancer\ShipX\Exception\InvalidRequestException;
use Stringable;

/** Optional label layout / type parameter. */
final class LabelType implements Stringable
{
    private const KNOWN = [
        'normal' => 'normal',
        'a6' => 'A6',
        'dpi300' => 'dpi300',
    ];

    private function __construct(public readonly string $value)
    {
    }

    public static function normal(): self
    {
        return new self('normal');
    }

    public static function a6(): self
    {
        return new self('A6');
    }

    public static function dpi300(): self
    {
        return new self('dpi300');
    }

    public static function fromWire(string $value): self
    {
        $trimmed = trim($value);
        $key = strtolower($trimmed);
        if ($trimmed === 'A6') {
            return self::a6();
        }
        if (!isset(self::KNOWN[$key])) {
            throw new InvalidRequestException('LabelType', 'must be one of: normal, A6, dpi300');
        }

        return new self(self::KNOWN[$key]);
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
