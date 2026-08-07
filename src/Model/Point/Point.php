<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Point;

use DevLancer\ShipX\Model\Common\Address;
use DevLancer\ShipX\ValueObject\PointName;

/** InPost point (Paczkomat / PaczkoPunkt / branch). */
final class Point
{
    /**
     * @param list<string> $type
     * @param list<string> $functions
     * @param list<string> $supportedLockerTemperatures
     */
    public function __construct(
        public readonly PointName $name,
        public readonly ?string $href = null,
        public readonly ?string $displayName = null,
        public readonly array $type = [],
        public readonly ?string $status = null,
        public readonly ?GeoPoint $location = null,
        public readonly ?string $locationType = null,
        public readonly ?string $locationDescription = null,
        public readonly ?float $distance = null,
        public readonly ?string $openingHours = null,
        public readonly ?Address $address = null,
        public readonly ?string $addressDetails = null,
        public readonly array $functions = [],
        public readonly ?bool $paymentAvailable = null,
        public readonly ?bool $location247 = null,
        public readonly ?bool $isNext = null,
        public readonly ?int $partnerId = null,
        public readonly ?string $imageUrl = null,
        public readonly ?string $phoneNumber = null,
        public readonly ?bool $virtual = null,
        public readonly ?bool $easyAccessZone = null,
        public readonly array $supportedLockerTemperatures = [],
    ) {
    }
}
