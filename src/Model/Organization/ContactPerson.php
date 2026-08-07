<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Organization;

use DevLancer\ShipX\Model\ResponseDtoInterface;

/** Contact person attached to an organization (not a full Peer). */
final class ContactPerson implements ResponseDtoInterface
{
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
    ) {
    }
}
