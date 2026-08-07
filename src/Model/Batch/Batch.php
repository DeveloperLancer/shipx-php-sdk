<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Batch;

use DateTimeImmutable;
use DevLancer\ShipX\ValueObject\BatchId;

/** Shipment batch (async per nested shipment). */
final class Batch
{
    /**
     * @param list<BatchShipmentRef> $shipments
     */
    public function __construct(
        public readonly BatchId $id,
        public readonly ?string $href = null,
        public readonly ?string $status = null,
        public readonly array $shipments = [],
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
