<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model;

/** ISO 3166-1 alpha-2 country code (extensible — unknown codes are kept). */
final class CountryCode extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return ['PL', 'DE', 'GB', 'CZ', 'SK', 'LT', 'LV', 'EE', 'IT', 'FR', 'ES', 'NL', 'BE', 'AT', 'IE'];
    }
}
