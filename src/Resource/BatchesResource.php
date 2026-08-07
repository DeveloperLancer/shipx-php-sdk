<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\BatchResponseHydrator;
use DevLancer\ShipX\Model\Batch\Batch;
use DevLancer\ShipX\Request\CreateBatchRequest;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use DevLancer\ShipX\ValueObject\BatchId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use Psr\Http\Message\ResponseInterface;

/**
 * Create and fetch shipment batches.
 *
 * Nested shipments are processed asynchronously; this SDK does not poll children.
 */
final class BatchesResource
{
    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<Batch>
     */
    public function create(OrganizationId $organizationId, CreateBatchRequest $request): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/batches';
        $response = $this->executor->executeDto('POST', $path, $request);
        $payload = $this->requireObject($response, 'createOrganizationBatchV1');

        return ApiResponse::fromResponse(
            BatchResponseHydrator::batch($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<Batch>
     */
    public function get(BatchId $batchId): ApiResponse
    {
        $path = '/v1/batches/' . $batchId->value;
        $response = $this->executor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getBatchByIdV1');

        return ApiResponse::fromResponse(
            BatchResponseHydrator::batch($payload),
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
