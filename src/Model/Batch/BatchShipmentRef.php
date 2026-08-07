<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Batch;

use DevLancer\ShipX\ValueObject\ShipmentId;

/** Nested shipment reference inside a batch. */
final class BatchShipmentRef
{
    public function __construct(
        public readonly ShipmentId $id,
        public readonly ?string $href = null,
        public readonly ?string $status = null,
    ) {
    }
}
