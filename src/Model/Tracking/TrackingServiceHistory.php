<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Tracking;

use DateTimeImmutable;
use DevLancer\ShipX\Model\Service;

/** Response for GET /v1/tracking/{number}/service_history. */
final class TrackingServiceHistory
{
    public function __construct(
        public readonly ?string $href = null,
        public readonly ?Service $service = null,
        public readonly ?Service $lastService = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
