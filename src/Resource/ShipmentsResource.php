<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\ShipmentResponseHydrator;
use DevLancer\ShipX\Model\Shipment\Shipment;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\Request\BulkBuyShipmentsRequest;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\SelectOfferRequest;
use DevLancer\ShipX\Request\SelectOffersBulkRequest;
use DevLancer\ShipX\Request\ShipmentListOptions;
use DevLancer\ShipX\Request\UpdateShipmentRequest;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use DevLancer\ShipX\ValueObject\OfferId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use Psr\Http\Message\ResponseInterface;

/**
 * Create, get, list and manage ShipX shipments (simplified + offer mode).
 *
 * Offer mode: omit service on create, then selectOffer + buy after offers_prepared.
 * Offers typically expire after ~5 minutes; a minimal update() may regenerate them.
 * This SDK does not poll for offers, confirmation, or buy completion.
 * cancel() maps to HTTP DELETE and is only accepted by the API in early statuses
 * (e.g. created / offers_prepared) — the SDK does not pre-check status locally.
 */
final class ShipmentsResource
{
    private const ACCEPT_LANGUAGES = ['pl_PL', 'en_GB', 'keys'];

    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * Create a shipment (simplified when service is set; offer mode when service is null).
     *
     * @return ApiResponse<Shipment>
     */
    public function create(OrganizationId $organizationId, CreateShipmentRequest $request): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/shipments';
        $response = $this->executor->executeDto('POST', $path, $request);
        $payload = $this->requireObject($response, 'createOrganizationShipmentV1');

        return ApiResponse::fromResponse(
            ShipmentResponseHydrator::shipment($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<Shipment>
     */
    public function get(ShipmentId $shipmentId): ApiResponse
    {
        $path = '/v1/shipments/' . $shipmentId->value;
        $response = $this->executor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getShipmentByIdV1');

        return ApiResponse::fromResponse(
            ShipmentResponseHydrator::shipment($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<PageResult<Shipment>>
     */
    public function list(OrganizationId $organizationId, ?ShipmentListOptions $options = null): ApiResponse
    {
        $options ??= new ShipmentListOptions();
        $headers = self::languageHeaders($options->acceptLanguage);
        $path = '/v1/organizations/' . $organizationId->value . '/shipments';
        $response = $this->executor->execute('GET', $path, $options->toQuery(), $headers);
        $payload = $this->requireObject($response, 'getOrganizationShipmentsV1');

        return ApiResponse::fromResponse(
            ShipmentResponseHydrator::shipmentList($payload),
            $response,
        );
    }

    /**
     * Update a shipment (partial PUT). Minimal body may regenerate offers.
     *
     * @return ApiResponse<Shipment>
     */
    public function update(ShipmentId $shipmentId, UpdateShipmentRequest $request): ApiResponse
    {
        $path = '/v1/shipments/' . $shipmentId->value;
        $response = $this->executor->executeDto('PUT', $path, $request);
        $payload = $this->requireObject($response, 'updateShipmentV1');

        return ApiResponse::fromResponse(
            ShipmentResponseHydrator::shipment($payload),
            $response,
        );
    }

    /**
     * Cancel a shipment (DELETE). Allowed for created / offers_prepared (API-enforced).
     *
     * @return ApiResponse<null>
     */
    public function cancel(ShipmentId $shipmentId): ApiResponse
    {
        $path = '/v1/shipments/' . $shipmentId->value;
        $response = $this->executor->execute('DELETE', $path);
        $this->requireEmptyOrNull($response, 'deleteShipmentV1');

        return ApiResponse::fromResponse(null, $response);
    }

    /**
     * @return ApiResponse<Shipment>
     */
    public function selectOffer(ShipmentId $shipmentId, OfferId $offerId): ApiResponse
    {
        $path = '/v1/shipments/' . $shipmentId->value . '/select_offer';
        $response = $this->executor->executeDto('POST', $path, new SelectOfferRequest($offerId));
        $payload = $this->requireObject($response, 'selectShipmentOfferV1');

        return ApiResponse::fromResponse(
            ShipmentResponseHydrator::shipment($payload),
            $response,
        );
    }

    /**
     * Pay for the selected offer. Purchase is async — this SDK does not poll.
     *
     * @return ApiResponse<Shipment>
     */
    public function buy(ShipmentId $shipmentId): ApiResponse
    {
        $path = '/v1/shipments/' . $shipmentId->value . '/buy';
        $response = $this->executor->executeJson('POST', $path, []);
        $payload = $this->requireObject($response, 'buyShipmentV1');

        return ApiResponse::fromResponse(
            ShipmentResponseHydrator::shipment($payload),
            $response,
        );
    }

    /**
     * Bulk offer selection. Upstream typically responds 204 No Content.
     *
     * @return ApiResponse<null>
     */
    public function selectOffers(OrganizationId $organizationId, SelectOffersBulkRequest $request): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/shipments/select_offers';
        $response = $this->executor->executeDto('POST', $path, $request);
        $this->requireEmptyOrNull($response, 'selectOrganizationShipmentOffersV1');

        return ApiResponse::fromResponse(null, $response);
    }

    /**
     * Bulk buy. Upstream is async; typically 204. This SDK does not poll confirmation.
     *
     * @return ApiResponse<null>
     */
    public function bulkBuy(OrganizationId $organizationId, BulkBuyShipmentsRequest $request): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/shipments/bulk_buy';
        $response = $this->executor->executeDto('POST', $path, $request);
        $this->requireEmptyOrNull($response, 'bulkBuyOrganizationShipmentsV1');

        return ApiResponse::fromResponse(null, $response);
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

    /**
     * @return array<string, string>
     */
    private static function languageHeaders(?string $acceptLanguage): array
    {
        if ($acceptLanguage === null) {
            return [];
        }
        if (!in_array($acceptLanguage, self::ACCEPT_LANGUAGES, true)) {
            throw new InvalidRequestException(
                'acceptLanguage',
                'must be one of: pl_PL, en_GB, keys',
            );
        }

        return ['Accept-Language' => $acceptLanguage];
    }
}
