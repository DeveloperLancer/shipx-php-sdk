<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Parcel weight as returned by ShipX. */
final class Weight implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?string $amount = null,
        public readonly ?string $unit = null,
    ) {
    }
}
