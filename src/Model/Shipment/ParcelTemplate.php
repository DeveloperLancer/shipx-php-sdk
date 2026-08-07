<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** Locker parcel size template (extensible). */
final class ParcelTemplate extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return ['small', 'medium', 'large'];
    }
}
