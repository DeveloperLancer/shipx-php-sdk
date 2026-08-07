<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\DispatchOrder;

use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** Nested shipment reference inside a dispatch order. */
final class DispatchOrderShipmentRef
{
    public function __construct(
        public readonly ShipmentId $id,
        public readonly ?string $href = null,
        public readonly ?TrackingNumber $trackingNumber = null,
    ) {
    }
}
