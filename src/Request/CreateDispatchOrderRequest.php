<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\Common\AddressInput;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;
use DevLancer\ShipX\ValueObject\ShipmentId;

/**
 * Create dispatch order body.
 *
 * Shipments must be confirmed and not already dispatched (enforced by API).
 * Mix of locker and courier shipments yields various_types_of_carrie.
 */
final class CreateDispatchOrderRequest implements RequestDtoInterface
{
    /**
     * @param array<int, ShipmentId> $shipments
     */
    public function __construct(
        public readonly array $shipments,
        public readonly AddressInput $address,
        public readonly string $name,
        public readonly string $phone,
        public readonly ?string $email = null,
        public readonly ?string $comment = null,
        public readonly ?string $officeHours = null,
    ) {
        RequestValidator::nonEmptyList($this->shipments, 'CreateDispatchOrderRequest.shipments');
        RequestValidator::nonEmptyString(trim($this->name), 'CreateDispatchOrderRequest.name');
        RequestValidator::nonEmptyString(trim($this->phone), 'CreateDispatchOrderRequest.phone');
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $ids = [];
        foreach ($this->shipments as $shipmentId) {
            $ids[] = $shipmentId->value;
        }

        $payload = [
            'shipments' => $ids,
            'address' => $this->address,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'comment' => $this->comment,
            'office_hours' => $this->officeHours,
        ];

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
