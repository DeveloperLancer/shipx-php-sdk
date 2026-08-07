<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Report;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** COD report `format` query value (extensible). */
final class CodReportFormat extends ExtensibleEnum
{
    public const CSV = 'csv';

    /** @return list<string> */
    public static function knownValues(): array
    {
        return [self::CSV];
    }

    public static function csv(): self
    {
        return self::fromString(self::CSV);
    }
}
