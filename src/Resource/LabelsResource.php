<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Label\DownloadedLabel;
use DevLancer\ShipX\Model\Label\LabelBulkMethod;
use DevLancer\ShipX\Request\LabelBulkDownloadRequest;
use DevLancer\ShipX\Request\LabelDownloadOptions;
use DevLancer\ShipX\Serialization\BinaryResponseDecoder;
use DevLancer\ShipX\Validation\RequestValidator;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;

/**
 * Download ShipX shipment labels (binary PDF / ZPL / EPL / ZIP).
 *
 * Requires shipment status confirmed (or later) and a sender token.
 * This SDK does not check shipment status locally.
 */
final class LabelsResource
{
    /** @var array<string, string> */
    private const ACCEPT = ['Accept' => '*/*'];

    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly BinaryResponseDecoder $decoder = new BinaryResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<DownloadedLabel>
     */
    public function download(ShipmentId $shipmentId, ?LabelDownloadOptions $options = null): ApiResponse
    {
        $options ??= new LabelDownloadOptions();
        $path = '/v1/shipments/' . $shipmentId->value . '/label';
        $response = $this->executor->execute('GET', $path, self::query($options), self::ACCEPT);
        $label = $this->decoder->decode(
            $response,
            'getShipmentLabelV1',
            $options->format,
            $options->type,
        );

        return ApiResponse::fromResponse($label, $response);
    }

    /**
     * @param array<int, ShipmentId> $shipmentIds
     *
     * @return ApiResponse<DownloadedLabel>
     */
    public function downloadMany(
        OrganizationId $organizationId,
        array $shipmentIds,
        ?LabelDownloadOptions $options = null,
        ?LabelBulkMethod $method = null,
    ): ApiResponse {
        $options ??= new LabelDownloadOptions();
        $method ??= LabelBulkMethod::get();
        $ids = self::assertShipmentIds($shipmentIds);
        $path = '/v1/organizations/' . $organizationId->value . '/shipments/labels';

        if ($method->isPost()) {
            $response = $this->executor->executeDto(
                'POST',
                $path,
                new LabelBulkDownloadRequest($options->format, $ids, $options->type),
                [],
                self::ACCEPT,
            );
            $operationId = 'createOrganizationShipmentLabelsV1';
        } else {
            $query = self::query($options);
            $query['shipment_ids'] = array_map(
                static fn (ShipmentId $id): int => $id->value,
                $ids,
            );
            $response = $this->executor->execute('GET', $path, $query, self::ACCEPT);
            $operationId = 'getOrganizationShipmentLabelsV1';
        }

        $label = $this->decoder->decode(
            $response,
            $operationId,
            $options->format,
            $options->type,
        );

        return ApiResponse::fromResponse($label, $response);
    }

    /**
     * @return array<string, scalar|null>
     */
    private static function query(LabelDownloadOptions $options): array
    {
        return [
            'format' => $options->format->toWire(),
            'type' => $options->type?->toWire(),
        ];
    }

    /**
     * @param array<int, ShipmentId> $shipmentIds
     *
     * @return list<ShipmentId>
     */
    private static function assertShipmentIds(array $shipmentIds): array
    {
        RequestValidator::nonEmptyList($shipmentIds, 'LabelsResource.shipmentIds');
        RequestValidator::itemLimit($shipmentIds, 100, 'LabelsResource.shipmentIds');

        /** @var list<ShipmentId> $shipmentIds */
        return $shipmentIds;
    }
}
