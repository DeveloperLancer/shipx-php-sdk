<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ExtensibleEnum;

/** Offer lifecycle status (extensible). */
final class OfferStatus extends ExtensibleEnum
{
    /** @return list<string> */
    public static function knownValues(): array
    {
        return ['in_preparation', 'available', 'unavailable', 'selected', 'bought', 'expired'];
    }
}
