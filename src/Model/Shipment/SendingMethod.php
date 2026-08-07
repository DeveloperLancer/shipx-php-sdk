<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** How the parcel is handed over to InPost (extensible). */
final class SendingMethod extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return ['dispatch_order', 'parcel_locker', 'pok', 'courier_pok'];
    }
}
