<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;
use DevLancer\ShipX\ValueObject\OfferId;
use DevLancer\ShipX\ValueObject\ShipmentId;

/** One row in bulk select_offers / bulk_buy payloads. */
final class ShipmentOfferSelection implements RequestDtoInterface
{
    public function __construct(
        public readonly int $id,
        public readonly ShipmentId $shipmentId,
        public readonly OfferId $offerId,
    ) {
        RequestValidator::integerMin($this->id, 1, 'ShipmentOfferSelection.id');
    }

    /**
     * @return array{id: int, shipment_id: int, offer_id: int}
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'shipment_id' => $this->shipmentId->value,
            'offer_id' => $this->offerId->value,
        ];
    }
}
