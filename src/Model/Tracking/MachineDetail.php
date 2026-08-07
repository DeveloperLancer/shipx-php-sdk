<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Tracking;

/** Thin machine detail object from tracking custom_attributes. */
final class MachineDetail
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $type = null,
        public readonly ?string $locationDescription = null,
        public readonly ?string $openingHours = null,
    ) {
    }
}
