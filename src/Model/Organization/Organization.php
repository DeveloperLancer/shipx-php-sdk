<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Organization;

use DateTimeImmutable;
use DevLancer\ShipX\Model\Common\Address;
use DevLancer\ShipX\Model\ResponseDtoInterface;
use DevLancer\ShipX\ValueObject\OrganizationId;

/** Organization available for the current ShipX token. */
final class Organization implements ResponseDtoInterface
{
    /**
     * @param list<string> $carriers
     * @param list<string> $services
     */
    public function __construct(
        public readonly OrganizationId $id,
        public readonly string $name,
        public readonly ?string $href = null,
        public readonly ?int $ownerId = null,
        public readonly ?string $taxId = null,
        public readonly ?string $bankAccountNumber = null,
        public readonly array $carriers = [],
        public readonly array $services = [],
        public readonly ?Address $address = null,
        public readonly ?Address $invoiceAddress = null,
        public readonly ?ContactPerson $contactPerson = null,
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
