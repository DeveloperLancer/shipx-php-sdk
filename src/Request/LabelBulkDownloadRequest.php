<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\Label\LabelFormat;
use DevLancer\ShipX\Model\Label\LabelType;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;
use DevLancer\ShipX\ValueObject\ShipmentId;

/** JSON body for POST bulk label download. */
final class LabelBulkDownloadRequest implements RequestDtoInterface
{
    /**
     * @param array<int, ShipmentId> $shipmentIds
     */
    public function __construct(
        public readonly LabelFormat $format,
        public readonly array $shipmentIds,
        public readonly ?LabelType $type = null,
    ) {
        RequestValidator::nonEmptyList($this->shipmentIds, 'LabelBulkDownloadRequest.shipmentIds');
        RequestValidator::itemLimit($this->shipmentIds, 100, 'LabelBulkDownloadRequest.shipmentIds');
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $ids = [];
        foreach ($this->shipmentIds as $shipmentId) {
            $ids[] = $shipmentId->value;
        }

        $payload = [
            'format' => $this->format->toWire(),
            'shipment_ids' => $ids,
            'type' => $this->type?->toWire(),
        ];

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
