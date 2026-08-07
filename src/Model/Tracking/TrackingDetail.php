<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Tracking;

use DateTimeImmutable;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;

/** One entry in tracking_details (newest first from API). */
final class TrackingDetail
{
    public function __construct(
        public readonly ShipmentStatus $status,
        public readonly ?string $originStatus = null,
        public readonly ?string $agency = null,
        public readonly ?string $location = null,
        public readonly ?DateTimeImmutable $datetime = null,
    ) {
    }
}
