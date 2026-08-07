<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\StatusResponseHydrator;
use DevLancer\ShipX\Model\Status\StatusDefinition;
use DevLancer\ShipX\Request\StatusListOptions;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;

/** Public statuses dictionary (no Authorization). */
final class StatusesResource
{
    public function __construct(
        private readonly RequestExecutor $publicExecutor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<list<StatusDefinition>>
     */
    public function list(?StatusListOptions $options = null): ApiResponse
    {
        $options ??= new StatusListOptions();
        $response = $this->publicExecutor->execute('GET', '/v1/statuses', $options->toQuery());
        $items = $this->decoder->decodeList($response, 'getStatusesV1');

        return ApiResponse::fromResponse(
            StatusResponseHydrator::statusList($items),
            $response,
        );
    }
}
