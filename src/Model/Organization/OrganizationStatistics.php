<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Organization;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Shipment counters for an organization. */
final class OrganizationStatistics implements ResponseDtoInterface
{
    public function __construct(
        public readonly int $toSend,
        public readonly int $inLogistics,
        public readonly int $delivered,
    ) {
    }
}
