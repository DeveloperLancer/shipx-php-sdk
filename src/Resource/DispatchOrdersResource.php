<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\DispatchOrderResponseHydrator;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrder;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrderComment;
use DevLancer\ShipX\Model\Label\DownloadedLabel;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\Request\CreateDispatchOrderRequest;
use DevLancer\ShipX\Request\DispatchOrderCommentRequest;
use DevLancer\ShipX\Request\DispatchOrderListOptions;
use DevLancer\ShipX\Request\DispatchOrderPrintoutOptions;
use DevLancer\ShipX\Serialization\BinaryResponseDecoder;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use DevLancer\ShipX\Validation\RequestValidator;
use DevLancer\ShipX\ValueObject\DispatchOrderId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use Psr\Http\Message\ResponseInterface;

/**
 * Create and manage courier pickup dispatch orders.
 *
 * Shipments should already be confirmed. After create, externalId may still be null —
 * refresh via get() or a webhook. This SDK does not poll.
 */
final class DispatchOrdersResource
{
    /** @var array<string, string> */
    private const ACCEPT = ['Accept' => '*/*'];

    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
        private readonly BinaryResponseDecoder $binaryDecoder = new BinaryResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<DispatchOrder>
     */
    public function create(OrganizationId $organizationId, CreateDispatchOrderRequest $request): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/dispatch_orders';
        $response = $this->executor->executeDto('POST', $path, $request);
        $payload = $this->requireObject($response, 'createOrganizationDispatchOrderV1');

        return ApiResponse::fromResponse(
            DispatchOrderResponseHydrator::dispatchOrder($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<PageResult<DispatchOrder>>
     */
    public function list(OrganizationId $organizationId, ?DispatchOrderListOptions $options = null): ApiResponse
    {
        $options ??= new DispatchOrderListOptions();
        $path = '/v1/organizations/' . $organizationId->value . '/dispatch_orders';
        $response = $this->executor->execute('GET', $path, $options->toQuery());
        $payload = $this->requireObject($response, 'getOrganizationDispatchOrdersV1');

        return ApiResponse::fromResponse(
            DispatchOrderResponseHydrator::dispatchOrderList($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<DispatchOrder>
     */
    public function get(DispatchOrderId $dispatchOrderId): ApiResponse
    {
        $path = '/v1/dispatch_orders/' . $dispatchOrderId->value;
        $response = $this->executor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getDispatchOrderByIdV1');

        return ApiResponse::fromResponse(
            DispatchOrderResponseHydrator::dispatchOrder($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<null>
     */
    public function delete(DispatchOrderId $dispatchOrderId): ApiResponse
    {
        $path = '/v1/dispatch_orders/' . $dispatchOrderId->value;
        $response = $this->executor->execute('DELETE', $path);
        $this->requireEmptyOrNull($response, 'deleteDispatchOrderV1');

        return ApiResponse::fromResponse(null, $response);
    }

    /**
     * @return ApiResponse<DispatchOrderComment>
     */
    public function addComment(OrganizationId $organizationId, DispatchOrderId $dispatchOrderId, string $comment): ApiResponse
    {
        $path = $this->commentPath($organizationId, $dispatchOrderId);
        $response = $this->executor->executeDto('POST', $path, new DispatchOrderCommentRequest($comment));
        $payload = $this->requireObject($response, 'createDispatchOrderCommentV1');

        return ApiResponse::fromResponse(
            DispatchOrderResponseHydrator::comment($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<DispatchOrderComment>
     */
    public function updateComment(OrganizationId $organizationId, DispatchOrderId $dispatchOrderId, string $comment): ApiResponse
    {
        $path = $this->commentPath($organizationId, $dispatchOrderId);
        $response = $this->executor->executeDto('PUT', $path, new DispatchOrderCommentRequest($comment));
        $payload = $this->requireObject($response, 'updateDispatchOrderCommentV1');

        return ApiResponse::fromResponse(
            DispatchOrderResponseHydrator::comment($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<null>
     */
    public function deleteComment(OrganizationId $organizationId, DispatchOrderId $dispatchOrderId): ApiResponse
    {
        $path = $this->commentPath($organizationId, $dispatchOrderId);
        $response = $this->executor->execute('DELETE', $path);
        $this->requireEmptyOrNull($response, 'deleteDispatchOrderCommentV1');

        return ApiResponse::fromResponse(null, $response);
    }

    /**
     * Download a single dispatch-order manifest (PDF).
     *
     * @return ApiResponse<DownloadedLabel>
     */
    public function downloadPrintout(
        DispatchOrderId $dispatchOrderId,
        ?DispatchOrderPrintoutOptions $options = null,
    ): ApiResponse {
        $options ??= new DispatchOrderPrintoutOptions();
        $path = '/v1/dispatch_orders/' . $dispatchOrderId->value . '/printout';
        $response = $this->executor->execute('GET', $path, $options->toQuery(), self::ACCEPT);
        $binary = $this->binaryDecoder->decode(
            $response,
            'getDispatchOrderPrintoutV1',
            $options->format,
            null,
        );

        return ApiResponse::fromResponse($binary, $response);
    }

    /**
     * Download manifests for dispatch orders and/or shipments (max 100 ids total).
     *
     * Provide dispatchOrderIds and/or shipmentIds (at least one non-empty list).
     *
     * @param array<int, DispatchOrderId> $dispatchOrderIds
     * @param array<int, ShipmentId>      $shipmentIds
     *
     * @return ApiResponse<DownloadedLabel>
     */
    public function downloadPrintouts(
        OrganizationId $organizationId,
        array $dispatchOrderIds = [],
        array $shipmentIds = [],
        ?DispatchOrderPrintoutOptions $options = null,
    ): ApiResponse {
        $options ??= new DispatchOrderPrintoutOptions();
        if ($dispatchOrderIds === [] && $shipmentIds === []) {
            throw new InvalidRequestException(
                'DispatchOrdersResource.downloadPrintouts',
                'provide dispatchOrderIds and/or shipmentIds',
            );
        }
        if ($dispatchOrderIds !== []) {
            RequestValidator::nonEmptyList($dispatchOrderIds, 'DispatchOrdersResource.dispatchOrderIds');
            RequestValidator::itemLimit($dispatchOrderIds, 100, 'DispatchOrdersResource.dispatchOrderIds');
        }
        if ($shipmentIds !== []) {
            RequestValidator::nonEmptyList($shipmentIds, 'DispatchOrdersResource.shipmentIds');
            RequestValidator::itemLimit($shipmentIds, 100, 'DispatchOrdersResource.shipmentIds');
        }

        $query = $options->toQuery();
        if ($dispatchOrderIds !== []) {
            $query['dispatch_order_id'] = array_values(array_map(
                static fn (DispatchOrderId $id): int => $id->value,
                $dispatchOrderIds,
            ));
        }
        if ($shipmentIds !== []) {
            $query['shipment_ids'] = array_values(array_map(
                static fn (ShipmentId $id): int => $id->value,
                $shipmentIds,
            ));
        }

        $path = '/v1/organizations/' . $organizationId->value . '/dispatch_orders/printouts';
        $response = $this->executor->execute('GET', $path, $query, self::ACCEPT);
        $binary = $this->binaryDecoder->decode(
            $response,
            'getOrganizationDispatchOrderPrintoutsV1',
            $options->format,
            null,
        );

        return ApiResponse::fromResponse($binary, $response);
    }

    private function commentPath(OrganizationId $organizationId, DispatchOrderId $dispatchOrderId): string
    {
        return '/v1/organizations/' . $organizationId->value
            . '/dispatch_orders/' . $dispatchOrderId->value . '/comment';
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

    private function requireEmptyOrNull(ResponseInterface $response, string $operationId): void
    {
        $payload = $this->decoder->decodeObject($response, $operationId);
        if ($payload !== null) {
            throw new ResponseMappingException('$', 'expected empty response body');
        }
    }
}
