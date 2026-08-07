<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ResponseDtoInterface;
use DevLancer\ShipX\ValueObject\PointName;

/** Shipment custom attributes as returned by ShipX. */
final class CustomAttributes implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?PointName $targetPoint = null,
        public readonly ?PointName $dropoffPoint = null,
        public readonly ?SendingMethod $sendingMethod = null,
    ) {
    }
}
