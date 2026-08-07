<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Http\HttpClientDependencies;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ShipXClientTest extends TestCase
{
    public function testCreateDefaultsToProduction(): void
    {
        $http = new FakeHttpClient([new Response(200, [], '{}')]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttp(
            Environment::production(),
            StaticTokenProvider::fromString('token'),
            new HttpClientDependencies($http, $messages, $messages),
        );

        $client->executor()->execute('GET', '/v1/organizations');

        self::assertSame(
            'https://api-shipx-pl.easypack24.net/v1/organizations',
            (string) $http->requestAt(0)->getUri(),
        );
        self::assertSame('Bearer token', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertTrue($client->isAuthenticated());
    }

    public function testCreateWithSandboxEnvironment(): void
    {
        $http = new FakeHttpClient([new Response(200, [], '{}')]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttp(
            Environment::sandbox(),
            StaticTokenProvider::fromString('sandbox-token'),
            new HttpClientDependencies($http, $messages, $messages),
        );

        $client->executor()->execute('GET', '/v1/organizations');

        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testStaticCreateBuildsWorkingClient(): void
    {
        $this->expectNotToPerformAssertions();
        ShipXClient::create(StaticTokenProvider::fromString('token'), Environment::sandbox());
    }

    public function testAuthedClientTrackingOmitsAuthorization(): void
    {
        $orgBody = self::fixture('Organization/list.json');
        $trackingBody = self::fixture('Tracking/tracking.json');
        $http = new FakeHttpClient([
            new Response(200, [], $orgBody),
            new Response(200, [], $trackingBody),
        ]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttp(
            Environment::sandbox(),
            StaticTokenProvider::fromString('token'),
            new HttpClientDependencies($http, $messages, $messages),
        );

        $client->organizations()->list();
        $client->tracking()->get(TrackingNumber::fromString('5200000123456'));

        self::assertSame('Bearer token', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame('', $http->requestAt(1)->getHeaderLine('Authorization'));
    }

    public function testCreatePublicRejectsAuthenticatedResources(): void
    {
        $http = new FakeHttpClient([]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttpPublic(
            Environment::production(),
            new HttpClientDependencies($http, $messages, $messages),
        );

        self::assertFalse($client->isAuthenticated());
        $this->expectException(ConfigurationException::class);
        $client->organizations()->get(OrganizationId::fromInt(1));
    }

    private static function fixture(string $relative): string
    {
        $content = file_get_contents(dirname(__DIR__) . '/Fixture/' . $relative);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $relative);
        }

        return $content;
    }
}
