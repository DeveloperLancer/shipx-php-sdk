<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Report\DownloadedReport;
use DevLancer\ShipX\Request\CodReportOptions;
use DevLancer\ShipX\Serialization\BinaryResponseDecoder;
use DevLancer\ShipX\ValueObject\OrganizationId;

/**
 * Organization reports (binary downloads).
 *
 * COD report bytes are not parsed into row DTOs — persist or parse in the application.
 */
final class ReportsResource
{
    /** @var array<string, string> */
    private const ACCEPT = ['Accept' => '*/*'];

    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly BinaryResponseDecoder $decoder = new BinaryResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<DownloadedReport>
     */
    public function cod(OrganizationId $organizationId, CodReportOptions $options): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/reports/cod';
        $response = $this->executor->execute('GET', $path, $options->toQuery(), self::ACCEPT);
        $report = $this->decoder->decodeBinary($response, 'getOrganizationCodReportV1');

        return ApiResponse::fromResponse($report, $response);
    }
}
