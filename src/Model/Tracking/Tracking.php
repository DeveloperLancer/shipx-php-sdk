<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Tracking;

use DateTimeImmutable;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** Public tracking snapshot for a parcel number. */
final class Tracking
{
    /**
     * @param list<TrackingDetail> $trackingDetails
     * @param list<string>         $expectedFlow
     */
    public function __construct(
        public readonly TrackingNumber $trackingNumber,
        public readonly ?Service $service = null,
        public readonly ?Service $type = null,
        public readonly ?ShipmentStatus $status = null,
        public readonly ?TrackingCustomAttributes $customAttributes = null,
        public readonly array $trackingDetails = [],
        public readonly array $expectedFlow = [],
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
