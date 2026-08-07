<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;

/** Parcel dimensions for create shipment (courier). */
final class DimensionsInput implements RequestDtoInterface
{
    public function __construct(
        public readonly string $length,
        public readonly string $width,
        public readonly string $height,
        public readonly string $unit = 'mm',
    ) {
    }

    /**
     * @return array{length: string, width: string, height: string, unit: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'unit' => $this->unit,
        ];
    }
}
