<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Mpk;

use DateTimeImmutable;
use DevLancer\ShipX\Model\ResponseDtoInterface;
use DevLancer\ShipX\ValueObject\MpkId;

/**
 * Place of cost creation (MPK) dictionary entry.
 *
 * Shipment field `mpk` uses this entry's {@see $name}, not {@see $id}.
 * Renaming does not rewrite historical shipment assignments.
 */
final class Mpk implements ResponseDtoInterface
{
    public function __construct(
        public readonly MpkId $id,
        public readonly string $name,
        public readonly string $description,
        public readonly ?string $href = null,
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
