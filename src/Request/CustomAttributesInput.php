<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Model\Shipment\SendingMethod;
use DevLancer\ShipX\ValueObject\PointName;

/** Custom attributes for create shipment. */
final class CustomAttributesInput implements RequestDtoInterface
{
    public function __construct(
        public readonly ?PointName $targetPoint = null,
        public readonly ?PointName $dropoffPoint = null,
        public readonly ?SendingMethod $sendingMethod = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'target_point' => $this->targetPoint,
            'dropoff_point' => $this->dropoffPoint,
            'sending_method' => $this->sendingMethod,
        ];

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
