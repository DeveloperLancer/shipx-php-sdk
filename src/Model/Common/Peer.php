<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Common;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Sender / receiver peer as returned by ShipX. */
final class Peer implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?string $name = null,
        public readonly ?string $companyName = null,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
        public readonly ?Address $address = null,
    ) {
    }
}
