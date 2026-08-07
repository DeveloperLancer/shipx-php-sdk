<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** Payload for `shipment_confirmed`. */
final class ShipmentConfirmedPayload implements WebhookPayloadInterface
{
    public function __construct(
        public readonly ShipmentId $shipmentId,
        public readonly TrackingNumber $trackingNumber,
    ) {
    }
}
