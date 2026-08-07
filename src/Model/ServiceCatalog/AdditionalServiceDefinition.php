<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\ServiceCatalog;

/** Nested additional service from GET /v1/services. */
final class AdditionalServiceDefinition
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $description,
    ) {
    }
}
