<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ResponseDtoInterface;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\ValueObject\OfferId;

/** Offer attached to a shipment (MVP hydration). */
final class Offer implements ResponseDtoInterface
{
    /**
     * @param list<string> $unavailabilityReasons
     */
    public function __construct(
        public readonly OfferId $id,
        public readonly ?OfferStatus $status = null,
        public readonly ?string $rate = null,
        public readonly ?string $currency = null,
        public readonly ?Service $service = null,
        public readonly ?string $carrier = null,
        public readonly array $unavailabilityReasons = [],
    ) {
    }
}
