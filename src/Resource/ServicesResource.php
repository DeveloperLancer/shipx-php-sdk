<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\ServiceCatalogHydrator;
use DevLancer\ShipX\Model\ServiceCatalog\ServiceDefinition;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;

/** Public services catalog (no Authorization). */
final class ServicesResource
{
    public function __construct(
        private readonly RequestExecutor $publicExecutor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<list<ServiceDefinition>>
     */
    public function list(): ApiResponse
    {
        $response = $this->publicExecutor->execute('GET', '/v1/services');
        $items = $this->decoder->decodeList($response, 'getServicesV1');

        return ApiResponse::fromResponse(
            ServiceCatalogHydrator::serviceList($items),
            $response,
        );
    }
}
