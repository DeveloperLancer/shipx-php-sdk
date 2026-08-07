<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Resource;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Http\ApiResponse;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Internal\OrganizationResponseHydrator;
use DevLancer\ShipX\Model\Organization\Organization;
use DevLancer\ShipX\Model\Organization\OrganizationStatistics;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\Request\OrganizationListOptions;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use DevLancer\ShipX\ValueObject\OrganizationId;

/** Read-only access to organizations available for the current token. */
final class OrganizationsResource
{
    private const ACCEPT_LANGUAGES = ['pl_PL', 'en_GB', 'keys'];

    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {
    }

    /**
     * @return ApiResponse<PageResult<Organization>>
     */
    public function list(?OrganizationListOptions $options = null): ApiResponse
    {
        $options ??= new OrganizationListOptions();
        $query = $options->page?->toQuery() ?? [];
        $headers = self::languageHeaders($options->acceptLanguage);
        $response = $this->executor->execute('GET', '/v1/organizations', $query, $headers);
        $payload = $this->requireObject($response, 'getOrganizationsV1');

        return ApiResponse::fromResponse(
            OrganizationResponseHydrator::organizationList($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<Organization>
     */
    public function get(OrganizationId $organizationId, ?string $acceptLanguage = null): ApiResponse
    {
        $headers = self::languageHeaders($acceptLanguage);
        $path = '/v1/organizations/' . $organizationId->value;
        $response = $this->executor->execute('GET', $path, [], $headers);
        $payload = $this->requireObject($response, 'getOrganizationByIdV1');

        return ApiResponse::fromResponse(
            OrganizationResponseHydrator::organization($payload),
            $response,
        );
    }

    /**
     * @return ApiResponse<OrganizationStatistics>
     */
    public function statistics(OrganizationId $organizationId): ApiResponse
    {
        $path = '/v1/organizations/' . $organizationId->value . '/statistics';
        $response = $this->executor->execute('GET', $path);
        $payload = $this->requireObject($response, 'getOrganizationStatisticsV1');

        return ApiResponse::fromResponse(
            OrganizationResponseHydrator::statistics($payload),
            $response,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function requireObject(\Psr\Http\Message\ResponseInterface $response, string $operationId): array
    {
        $payload = $this->decoder->decodeObject($response, $operationId);
        if ($payload === null) {
            throw new ResponseMappingException('$', 'successful response body is empty');
        }

        return $payload;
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
