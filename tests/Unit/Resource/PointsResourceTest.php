<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\Http\HttpClientDependencies;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Point\GeoPoint;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\PointListOptions;
use DevLancer\ShipX\Resource\PointsResource;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\PointName;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PointsResourceTest extends TestCase
{
    public function testGetSendsBearerAndEncodedPath(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('point_kra02app.json'))]);
        $point = $this->resource($http)->get(PointName::fromString('KRA02APP'))->data;

        self::assertSame('Bearer test-token', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/points/KRA02APP',
            (string) $http->requestAt(0)->getUri(),
        );
        self::assertSame('KRA02APP', $point->name->value);
        self::assertSame(['parcel_locker', 'parcel_locker_only'], $point->type);
        self::assertTrue($point->paymentAvailable);
        self::assertSame(120.5, $point->distance);
        self::assertSame(['4', '20'], $point->supportedLockerTemperatures);
    }

    public function testListHydratesTotalPagesAndIgnoresUnknownFields(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $page = $this->resource($http)->list(
            new PointListOptions(
                page: new Page(1, 25),
                type: 'parcel_locker',
                paymentAvailable: true,
                location247: true,
            ),
        )->data;

        self::assertCount(1, $page->items);
        self::assertSame(3, $page->totalPages);
        self::assertSame('KRA02APP', $page->items[0]->name->value);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/points?page=1&per_page=25&type=parcel_locker&payment_available=true&location_247=true',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testListRelativePointQuery(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $this->resource($http)->list(new PointListOptions(
            relativePoint: new GeoPoint(52.123, 19.321),
            maxDistance: 5000,
            sortBy: 'distance_to_relative_point',
            name: ['A', 'B'],
            fields: ['name', 'location'],
        ));

        $uri = (string) $http->requestAt(0)->getUri();
        self::assertStringContainsString('relative_point=52.123%2C19.321', $uri);
        self::assertStringContainsString('max_distance=5000', $uri);
        self::assertStringContainsString('sort_by=distance_to_relative_point', $uri);
        self::assertStringContainsString('name=A%2CB', $uri);
        self::assertStringContainsString('fields=name%2Clocation', $uri);
        self::assertStringNotContainsString('name%5B%5D', $uri);
    }

    public function testGetNotFound(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/resource_not_found.json');
        if ($body === false) {
            throw new RuntimeException('Unable to read resource_not_found.json');
        }
        $http = new FakeHttpClient([new Response(404, [], $body)]);

        $this->expectException(NotFoundException::class);
        $this->resource($http)->get(PointName::fromString('MISSING'));
    }

    public function testCreatePublicRejectsPoints(): void
    {
        $http = new FakeHttpClient([]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttpPublic(
            Environment::sandbox(),
            new HttpClientDependencies($http, $messages, $messages),
        );

        $this->expectException(ConfigurationException::class);
        $client->points();
    }

    private function resource(FakeHttpClient $http): PointsResource
    {
        $psr = new Psr17Factory();

        return new PointsResource(new RequestExecutor(
            Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Point/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $file);
        }

        return $content;
    }
}
