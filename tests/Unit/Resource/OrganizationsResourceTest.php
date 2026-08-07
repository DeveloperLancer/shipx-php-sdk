<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\AuthorizationException;
use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\OrganizationListOptions;
use DevLancer\ShipX\Resource\OrganizationsResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\OrganizationId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OrganizationsResourceTest extends TestCase
{
    public function testListReturnsPageResult(): void
    {
        $http = new FakeHttpClient([new Response(200, ['X-Request-ID' => 'req-1'], self::fixture('list.json'))]);
        $result = $this->resource($http)->list();

        self::assertSame(200, $result->statusCode);
        self::assertSame('req-1', $result->requestId);
        self::assertCount(1, $result->data->items);
        self::assertSame('ShipX', $result->data->items[0]->name);
        self::assertSame('Bearer test-token', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testListAddsPaginationQueryWhenPageProvided(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $this->resource($http)->list(new OrganizationListOptions(new Page(2, 50)));

        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations?page=2&per_page=50',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testListOmitsPaginationQueryWhenPageMissing(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $this->resource($http)->list(new OrganizationListOptions());

        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testListSendsAcceptLanguageWhenSet(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $this->resource($http)->list(new OrganizationListOptions(acceptLanguage: 'en_GB'));

        self::assertSame('en_GB', $http->requestAt(0)->getHeaderLine('Accept-Language'));
    }

    public function testGetHydratesOrganization(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('get.json'))]);
        $organization = $this->resource($http)->get(OrganizationId::fromInt(1))->data;

        self::assertSame(1, $organization->id->value);
        self::assertSame(['inpost_locker_standard', 'inpost_courier_standard'], $organization->services);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testStatisticsHydratesCounters(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('statistics.json'))]);
        $stats = $this->resource($http)->statistics(OrganizationId::fromInt(1))->data;

        self::assertSame(23, $stats->toSend);
        self::assertSame(31, $stats->inLogistics);
        self::assertSame(58, $stats->delivered);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1/statistics',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testGetNotFoundMapsToNotFoundException(): void
    {
        $body = self::errorFixture('resource_not_found.json');
        $http = new FakeHttpClient([new Response(404, [], $body)]);

        try {
            $this->resource($http)->get(OrganizationId::fromInt(999));
            self::fail('Expected NotFoundException');
        } catch (NotFoundException $exception) {
            self::assertSame('getOrganizationByIdV1', $exception->operationId);
            self::assertSame('resource_not_found', $exception->error);
        }
    }

    public function testGetForbiddenMapsToAuthorizationException(): void
    {
        $body = self::errorFixture('access_forbidden.json');
        $http = new FakeHttpClient([new Response(403, [], $body)]);

        $this->expectException(AuthorizationException::class);
        $this->resource($http)->get(OrganizationId::fromInt(1));
    }

    public function testUsesProductionHostWhenConfigured(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $this->resource($http, Environment::production())->list();

        self::assertSame(
            'https://api-shipx-pl.easypack24.net/v1/organizations',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    private function resource(FakeHttpClient $http, ?Environment $environment = null): OrganizationsResource
    {
        $psr = new Psr17Factory();

        return new OrganizationsResource(new RequestExecutor(
            $environment ?? Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Organization/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read fixture ' . $file);
        }

        return $content;
    }

    private static function errorFixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read error fixture ' . $file);
        }

        return $content;
    }
}
