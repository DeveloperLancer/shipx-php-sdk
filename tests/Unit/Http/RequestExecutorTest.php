<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Http;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Exception\InvalidTransportRequestException;
use DevLancer\ShipX\Exception\NetworkTransportException;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\SdkVersion;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\Tests\Support\FakeNetworkException;
use DevLancer\ShipX\Tests\Support\FakeRequestException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class RequestExecutorTest extends TestCase
{
    public function testBuildsAbsoluteGetWithBearerAndUserAgent(): void
    {
        $http = new FakeHttpClient([new Response(200, [], '{}')]);
        $messages = new Psr17Factory();
        $executor = new RequestExecutor(
            Environment::production(),
            $http,
            $messages,
            $messages,
            StaticTokenProvider::fromString('token-1'),
        );

        $executor->execute('GET', '/v1/organizations', ['page' => 1, 'unused' => null]);

        $request = $http->requestAt(0);
        self::assertSame('GET', $request->getMethod());
        self::assertSame('https://api-shipx-pl.easypack24.net/v1/organizations?page=1', (string) $request->getUri());
        self::assertSame('Bearer token-1', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertSame('shipx-php-sdk', $request->getHeaderLine('X-User-Agent'));
        self::assertSame(SdkVersion::VERSION, $request->getHeaderLine('X-User-Agent-Version'));
    }

    public function testOmitsAuthorizationWhenTokenProviderIsNull(): void
    {
        $http = new FakeHttpClient([new Response(200, [], '{}')]);
        $messages = new Psr17Factory();
        $executor = new RequestExecutor(Environment::sandbox(), $http, $messages, $messages, null);

        $executor->execute('GET', '/v1/tracking/123');

        self::assertSame('', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/tracking/123',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testExecuteJsonSendsBodyAndContentType(): void
    {
        $http = new FakeHttpClient([new Response(201, [], '{}')]);
        $messages = new Psr17Factory();
        $executor = new RequestExecutor(
            Environment::production(),
            $http,
            $messages,
            $messages,
            StaticTokenProvider::fromString('t'),
        );

        $executor->executeJson('POST', '/v1/organizations/1/shipments', ['service' => 'inpost_locker_standard']);

        $request = $http->requestAt(0);
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('{"service":"inpost_locker_standard"}', (string) $request->getBody());
    }

    public function testExecuteDtoNormalizesRequest(): void
    {
        $http = new FakeHttpClient([new Response(200, [], '{}')]);
        $messages = new Psr17Factory();
        $executor = new RequestExecutor(
            Environment::production(),
            $http,
            $messages,
            $messages,
            StaticTokenProvider::fromString('t'),
        );
        $dto = new class implements RequestDtoInterface {
            /** @return array{name: string} */
            public function jsonSerialize(): array
            {
                return ['name' => 'demo'];
            }
        };

        $executor->executeDto('POST', '/v1/mpks', $dto);

        self::assertSame('{"name":"demo"}', (string) $http->requestAt(0)->getBody());
    }

    public function testEncodesListQueryParameters(): void
    {
        $http = new FakeHttpClient([new Response(200, [], '{}')]);
        $messages = new Psr17Factory();
        $executor = new RequestExecutor(
            Environment::production(),
            $http,
            $messages,
            $messages,
            StaticTokenProvider::fromString('t'),
        );

        $executor->execute('GET', '/v1/organizations/1/shipments/labels', ['shipment_ids' => [1, 2]]);

        $query = $http->requestAt(0)->getUri()->getQuery();
        self::assertStringContainsString('shipment_ids', $query);
        self::assertStringContainsString('1', $query);
        self::assertStringContainsString('2', $query);
    }

    public function testRejectsInvalidPath(): void
    {
        $http = new FakeHttpClient();
        $messages = new Psr17Factory();
        $executor = new RequestExecutor(Environment::production(), $http, $messages, $messages);

        $this->expectException(ConfigurationException::class);
        $executor->execute('GET', '/v1/organizations?page=1');
    }

    public function testMapsNetworkException(): void
    {
        $messages = new Psr17Factory();
        $request = $messages->createRequest('GET', 'https://example.test');
        $http = new FakeHttpClient([new FakeNetworkException($request, 'down')]);
        $executor = new RequestExecutor(Environment::production(), $http, $messages, $messages);

        $this->expectException(NetworkTransportException::class);
        $executor->execute('GET', '/v1/organizations');
    }

    public function testMapsRequestException(): void
    {
        $messages = new Psr17Factory();
        $request = $messages->createRequest('GET', 'https://example.test');
        $http = new FakeHttpClient([new FakeRequestException($request, 'bad')]);
        $executor = new RequestExecutor(Environment::production(), $http, $messages, $messages);

        $this->expectException(InvalidTransportRequestException::class);
        $executor->execute('GET', '/v1/organizations');
    }

    public function testReturnsErrorStatusWithoutThrowing(): void
    {
        $http = new FakeHttpClient([new Response(404, [], '{"error":"resource_not_found"}')]);
        $messages = new Psr17Factory();
        $executor = new RequestExecutor(
            Environment::production(),
            $http,
            $messages,
            $messages,
            StaticTokenProvider::fromString('t'),
        );

        $response = $executor->execute('GET', '/v1/shipments/1');

        self::assertSame(404, $response->getStatusCode());
    }
}
