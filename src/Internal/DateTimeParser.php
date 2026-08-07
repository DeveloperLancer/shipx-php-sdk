<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DateTimeImmutable;
use DevLancer\ShipX\Exception\ResponseMappingException;

/** @internal Parses ShipX offset date-times into DateTimeImmutable. */
final class DateTimeParser
{
    public static function parse(string $value, string $path = '$'): DateTimeImmutable
    {
        if (preg_match(
            '/^[0-9]{4}-[0-9]{2}-[0-9]{2}[T ][0-9]{2}:[0-9]{2}:[0-9]{2}(?:\.[0-9]+)?(?:Z|[+-][0-9]{2}:[0-9]{2})$/D',
            $value,
        ) !== 1) {
            throw new ResponseMappingException($path, 'must be an ISO-8601 date-time with an explicit offset');
        }

        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            throw new ResponseMappingException($path, 'must be a valid date-time');
        }
    }

    /**
     * Parses ShipX webhook `event_ts` (docs format: `Y-m-d H:i:s O`, e.g. `2020-03-20 15:08:06 +0100`).
     *
     * Distinct from ISO-8601 response date-times handled by {@see parse()}.
     */
    public static function parseWebhookTs(string $value, string $path = '$'): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s O', $value);
        if ($parsed instanceof DateTimeImmutable && self::createFromFormatClean()) {
            return $parsed;
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s P', $value);
        if ($parsed instanceof DateTimeImmutable && self::createFromFormatClean()) {
            return $parsed;
        }

        throw new ResponseMappingException(
            $path,
            'must be a webhook event_ts (Y-m-d H:i:s O, e.g. 2020-03-20 15:08:06 +0100)',
        );
    }

    private static function createFromFormatClean(): bool
    {
        $errors = DateTimeImmutable::getLastErrors();
        if ($errors === false) {
            return true;
        }

        return $errors['warning_count'] === 0 && $errors['error_count'] === 0;
    }
}
