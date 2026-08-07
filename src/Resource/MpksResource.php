<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\MpkResponseHydrator;
use DevLancer\ShipX\Model\Mpk\Mpk;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\Request\MpkListOptions;
use DevLancer\ShipX\Request\MpkWriteRequest;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use DevLancer\ShipX\ValueObject\MpkId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use Psr\Http\Message\ResponseInterface;

/**
 * MPK (place of cost creation) dictionary CRUD.
 *
 * Shipment `mpk` field uses the entry {@see Mpk::$name}, not {@see MpkId}.
 * Renaming an MPK does not rewrite historical shipment assignments.
 * There is no DELETE endpoint in the ShipX inventory.
 */
final class MpksResource
{
    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<PageResult<Mpk>>
     */
    public function list(OrganizationId $organizationId, ?MpkListOptions $options = null): ApiResponse
    {
        $options ??= new MpkListOptions();
        $path = '/v1/organizations/' . $organizationId->value . '/mpks';
        $response = $this->executor->execute('GET', $path, $options->toQuery());
        $payload = $this->requireObject($response, 'getOrganizationMpksV1');

        return ApiResponse::fromResponse(
            MpkResponseHydrator::mpkList($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<Mpk>
     */
    public function create(OrganizationId $organizationId, MpkWriteRequest $request): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/mpks';
        $response = $this->executor->executeDto('POST', $path, $request);
        $payload = $this->requireObject($response, 'createOrganizationMpkV1');

        return ApiResponse::fromResponse(
            MpkResponseHydrator::mpk($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<Mpk>
     */
    public function get(MpkId $mpkId): ApiResponse
    {
        $path = '/v1/mpks/' . $mpkId->value;
        $response = $this->executor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getMpkByIdV1');

        return ApiResponse::fromResponse(
            MpkResponseHydrator::mpk($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<Mpk>
     */
    public function update(MpkId $mpkId, MpkWriteRequest $request): ApiResponse
    {
        $path = '/v1/mpks/' . $mpkId->value;
        $response = $this->executor->executeDto('PUT', $path, $request);
        $payload = $this->requireObject($response, 'updateMpkV1');

        return ApiResponse::fromResponse(
            MpkResponseHydrator::mpk($payload),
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
