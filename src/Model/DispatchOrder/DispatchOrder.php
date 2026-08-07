<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\DispatchOrder;

use DateTimeImmutable;
use DevLancer\ShipX\Model\Common\Address;
use DevLancer\ShipX\ValueObject\DispatchOrderId;
use DevLancer\ShipX\ValueObject\Money;

/**
 * ShipX dispatch order (courier pickup request).
 *
 * After create, externalId may be null until the application refreshes via get() or a webhook.
 * This SDK does not poll.
 */
final class DispatchOrder
{
    /**
     * @param list<DispatchOrderShipmentRef> $shipments
     * @param list<DispatchOrderComment>     $comments
     * @param list<string>                   $statuses
     */
    public function __construct(
        public readonly DispatchOrderId $id,
        public readonly DispatchOrderStatus $status,
        public readonly ?string $href = null,
        public readonly ?string $externalId = null,
        public readonly ?Money $price = null,
        public readonly ?Address $address = null,
        public readonly array $shipments = [],
        public readonly array $comments = [],
        public readonly array $statuses = [],
        public readonly ?string $name = null,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly ?string $officeHours = null,
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
