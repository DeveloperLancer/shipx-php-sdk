<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Parcel as returned by ShipX. */
final class Parcel implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?string $id = null,
        public readonly ?ParcelTemplate $template = null,
        public readonly ?Dimensions $dimensions = null,
        public readonly ?Weight $weight = null,
        public readonly ?bool $isNonStandard = null,
    ) {
    }
}
