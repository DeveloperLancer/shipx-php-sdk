<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;

/** Body for POST .../shipments/bulk_buy (max 100). Response is typically 204 / async. */
final class BulkBuyShipmentsRequest implements RequestDtoInterface
{
    /**
     * @param array<int, ShipmentOfferSelection> $shipments
     */
    public function __construct(public readonly array $shipments)
    {
        RequestValidator::nonEmptyList($this->shipments, 'BulkBuyShipmentsRequest.shipments');
        RequestValidator::itemLimit($this->shipments, 100, 'BulkBuyShipmentsRequest.shipments');
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $shipments = [];
        foreach ($this->shipments as $selection) {
            $shipments[] = $selection->jsonSerialize();
        }

        return ['shipments' => $shipments];
    }
}
