<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** Payload for `shipment_status_changed`. */
final class ShipmentStatusChangedPayload implements WebhookPayloadInterface
{
    public function __construct(
        public readonly ShipmentId $shipmentId,
        public readonly ShipmentStatus $status,
        public readonly ?TrackingNumber $trackingNumber = null,
        public readonly ?TrackingNumber $returnTrackingNumber = null,
    ) {
    }
}
