<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;

/** Parcel weight for create shipment. */
final class WeightInput implements RequestDtoInterface
{
    public function __construct(
        public readonly string $amount,
        public readonly string $unit = 'kg',
    ) {
    }

    /**
     * @return array{amount: string, unit: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'amount' => $this->amount,
            'unit' => $this->unit,
        ];
    }
}
