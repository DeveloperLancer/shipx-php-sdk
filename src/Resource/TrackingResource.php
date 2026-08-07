<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\TrackingResponseHydrator;
use DevLancer\ShipX\Model\Tracking\Tracking;
use DevLancer\ShipX\Model\Tracking\TrackingServiceHistory;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use Psr\Http\Message\ResponseInterface;

/** Public tracking endpoints (no Authorization). */
final class TrackingResource
{
    public function __construct(
        private readonly RequestExecutor $publicExecutor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<Tracking>
     */
    public function get(TrackingNumber $trackingNumber): ApiResponse
    {
        $path = '/v1/tracking/' . rawurlencode($trackingNumber->value);
        $response = $this->publicExecutor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getTrackingByNumberV1');

        return ApiResponse::fromResponse(
            TrackingResponseHydrator::tracking($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<TrackingServiceHistory>
     */
    public function serviceHistory(TrackingNumber $trackingNumber): ApiResponse
    {
        $path = '/v1/tracking/' . rawurlencode($trackingNumber->value) . '/service_history';
        $response = $this->publicExecutor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getTrackingServiceHistoryV1');

        return ApiResponse::fromResponse(
            TrackingResponseHydrator::serviceHistory($payload),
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
