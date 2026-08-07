<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Label;

use Stringable;

/** Transport method for bulk label download. */
final class LabelBulkMethod implements Stringable
{
    private function __construct(public readonly string $value)
    {
    }

    public static function get(): self
    {
        return new self('get');
    }

    public static function post(): self
    {
        return new self('post');
    }

    public function isGet(): bool
    {
        return $this->value === 'get';
    }

    public function isPost(): bool
    {
        return $this->value === 'post';
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
