<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Status;

use DevLancer\ShipX\Model\Shipment\ShipmentStatus;

/** Entry from GET /v1/statuses. */
final class StatusDefinition
{
    public function __construct(
        public readonly ShipmentStatus $name,
        public readonly string $title,
        public readonly string $description,
    ) {
    }
}
