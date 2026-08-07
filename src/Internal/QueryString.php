<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

/** Builds RFC3986 query strings with empty-bracket list encoding (`key[]=`). */
final class QueryString
{
    /**
     * @param array<string, scalar|array<int, scalar>|null> $query
     */
    public static function build(array $query): string
    {
        $parts = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (is_array($value)) {
                if (!array_is_list($value)) {
                    throw new \InvalidArgumentException(sprintf('Query parameter "%s" must be a list when array.', $key));
                }
                foreach ($value as $item) {
                    $parts[] = self::encode($key . '[]') . '=' . self::encode((string) $item);
                }
                continue;
            }
            $parts[] = self::encode($key) . '=' . self::encode((string) $value);
        }

        return implode('&', $parts);
    }

    private static function encode(string $value): string
    {
        return rawurlencode($value);
    }
}
