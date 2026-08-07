<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Tracking;

use DevLancer\ShipX\ValueObject\PointName;

/** Tracking custom_attributes subset. */
final class TrackingCustomAttributes
{
    public function __construct(
        public readonly ?string $size = null,
        public readonly ?PointName $targetMachineId = null,
        public readonly ?PointName $dropoffMachineId = null,
        public readonly ?MachineDetail $targetMachineDetail = null,
        public readonly ?MachineDetail $dropoffMachineDetail = null,
    ) {
    }
}
