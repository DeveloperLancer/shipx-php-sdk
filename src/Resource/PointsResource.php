<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\PointResponseHydrator;
use DevLancer\ShipX\Model\Point\Point;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\Request\PointListOptions;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use DevLancer\ShipX\ValueObject\PointName;
use Psr\Http\Message\ResponseInterface;

/**
 * Search and fetch InPost points (Paczkomaty / PaczkoPunkty).
 *
 * Typical checkout filters: type=parcel_locker, paymentAvailable, location247, functions=parcel_send.
 */
final class PointsResource
{
    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<PageResult<Point>>
     */
    public function list(?PointListOptions $options = null): ApiResponse
    {
        $options ??= new PointListOptions();
        $response = $this->executor->execute('GET', '/v1/points', $options->toQuery());
        $payload = $this->requireObject($response, 'getPointsV1');

        return ApiResponse::fromResponse(
            PointResponseHydrator::pointList($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<Point>
     */
    public function get(PointName $pointName): ApiResponse
    {
        $path = '/v1/points/' . rawurlencode($pointName->value);
        $response = $this->executor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getPointByNameV1');

        return ApiResponse::fromResponse(
            PointResponseHydrator::point($payload),
            $response,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function requireObject(ResponseInterface $response, string $operationId): array
    {
        $payload = $this->decoder->decodeObject($response, $operationId);
        if ($payload === null) {
            throw new ResponseMappingException('$', 'successful response body is empty');
        }

        return $payload;
    }
}
