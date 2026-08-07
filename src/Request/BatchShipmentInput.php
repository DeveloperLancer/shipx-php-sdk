<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;

/**
 * One shipment inside a batch create payload.
 *
 * `id` is a client correlation id for validation errors (not a ShipX shipment id).
 */
final class BatchShipmentInput implements RequestDtoInterface
{
    public function __construct(
        public readonly int $id,
        public readonly CreateShipmentRequest $shipment,
    ) {
        RequestValidator::integerMin($this->id, 1, 'BatchShipmentInput.id');
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id] + $this->shipment->jsonSerialize();
    }
}
