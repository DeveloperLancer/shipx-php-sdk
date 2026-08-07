<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\ServiceCatalog;

use DevLancer\ShipX\Model\Service;

/** Entry from GET /v1/services. */
final class ServiceDefinition
{
    /**
     * @param list<AdditionalServiceDefinition> $additionalServices
     */
    public function __construct(
        public readonly Service $id,
        public readonly string $name,
        public readonly string $description,
        public readonly array $additionalServices = [],
    ) {
    }
}
