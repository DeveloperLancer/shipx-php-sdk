<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Common;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Postal address as returned by ShipX. */
final class Address implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?string $street = null,
        public readonly ?string $buildingNumber = null,
        public readonly ?string $line1 = null,
        public readonly ?string $line2 = null,
        public readonly ?string $city = null,
        public readonly ?string $postCode = null,
        public readonly ?string $countryCode = null,
    ) {
    }
}
