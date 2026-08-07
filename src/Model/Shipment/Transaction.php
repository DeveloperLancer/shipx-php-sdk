<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Transaction attached to a shipment (MVP hydration). */
final class Transaction implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?TransactionStatus $status = null,
    ) {
    }
}
