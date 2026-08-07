<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Parcel dimensions as returned by ShipX. */
final class Dimensions implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?string $length = null,
        public readonly ?string $width = null,
        public readonly ?string $height = null,
        public readonly ?string $unit = null,
    ) {
    }
}
