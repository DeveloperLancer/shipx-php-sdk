<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Validation;

use DevLancer\ShipX\Exception\InvalidRequestException;

/** Shared request-side validation helpers (von-halsky pattern). */
final class RequestValidator
{
    public static function integerRange(int $value, int $minimum, int $maximum, string $fieldPath): void
    {
        if ($value < $minimum || $value > $maximum) {
            throw new InvalidRequestException($fieldPath, sprintf('must be between %d and %d', $minimum, $maximum));
        }
    }

    public static function integerMin(int $value, int $minimum, string $fieldPath): void
    {
        if ($value < $minimum) {
            throw new InvalidRequestException($fieldPath, sprintf('must be an integer >= %d', $minimum));
        }
    }

    public static function stringLength(string $value, int $minimum, int $maximum, string $fieldPath): void
    {
        $result = preg_match_all('/./us', $value);
        if ($result === false) {
            throw new InvalidRequestException($fieldPath, 'must contain valid UTF-8');
        }
        if ($result < $minimum || $result > $maximum) {
            throw new InvalidRequestException(
                $fieldPath,
                sprintf('must contain between %d and %d characters', $minimum, $maximum),
            );
        }
    }

    public static function nonEmptyString(string $value, string $fieldPath, int $maximum = 255): void
    {
        self::stringLength($value, 1, $maximum, $fieldPath);
    }

    /**
     * @param array<mixed> $values
     */
    public static function itemLimit(array $values, int $maximum, string $fieldPath): void
    {
        if (count($values) > $maximum) {
            throw new InvalidRequestException($fieldPath, sprintf('must contain at most %d items', $maximum));
        }
    }

    /**
     * @param array<mixed> $values
     */
    public static function nonEmptyList(array $values, string $fieldPath): void
    {
        if ($values === [] || !array_is_list($values)) {
            throw new InvalidRequestException($fieldPath, 'must be a non-empty list');
        }
    }

    public static function required(mixed $value, string $fieldPath, string $reason = 'is required'): void
    {
        if ($value === null) {
            throw new InvalidRequestException($fieldPath, $reason);
        }
    }
}
