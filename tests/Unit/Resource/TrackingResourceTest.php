<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\BadRequestException;
use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\Http\HttpClientDependencies;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Resource\TrackingResource;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TrackingResourceTest extends TestCase
{
    public function testGetHydratesTrackingWithoutAuthorization(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('tracking.json'))]);
        $tracking = $this->resource($http)->get(TrackingNumber::fromString('5200000123456'))->data;

        self::assertSame('', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://api-shipx-pl.easypack24.net/v1/tracking/5200000123456',
            (string) $http->requestAt(0)->getUri(),
        );
        self::assertSame('delivered', $tracking->status?->value);
        self::assertCount(2, $tracking->trackingDetails);
        self::assertSame('DOR', $tracking->trackingDetails[0]->originStatus);
        self::assertNull($tracking->trackingDetails[0]->agency);
        self::assertSame([], $tracking->expectedFlow);
        self::assertSame('KAT07A', $tracking->customAttributes?->targetMachineId?->value);
    }

    public function testGetEncodesTrackingNumberInPath(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('tracking.json'))]);
        $this->resource($http)->get(TrackingNumber::fromString('ABC DEF'));

        self::assertSame(
            'https://api-shipx-pl.easypack24.net/v1/tracking/ABC%20DEF',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testServiceHistory(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('service_history.json'))]);
        $history = $this->resource($http)->serviceHistory(TrackingNumber::fromString('5200000123456'))->data;

        self::assertSame('inpost_locker_standard', $history->lastService?->value);
        self::assertStringContainsString('/service_history', (string) $http->requestAt(0)->getUri());
    }

    public function testUknownTrackingNumber(): void
    {
        $http = new FakeHttpClient([new Response(400, [], self::fixture('uknown_tracking_number.json'))]);

        try {
            $this->resource($http)->get(TrackingNumber::fromString('bad'));
            self::fail('Expected BadRequestException');
        } catch (BadRequestException $exception) {
            self::assertSame('uknown_tracking_number', $exception->error);
            self::assertSame('getTrackingByNumberV1', $exception->operationId);
        }
    }

    public function testNotFound(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/resource_not_found.json');
        if ($body === false) {
            throw new RuntimeException('Unable to read resource_not_found.json');
        }
        $http = new FakeHttpClient([new Response(404, [], $body)]);

        $this->expectException(NotFoundException::class);
        $this->resource($http)->get(TrackingNumber::fromString('missing'));
    }

    public function testCreatePublicClientTracking(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('tracking.json'))]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttpPublic(
            Environment::production(),
            new HttpClientDependencies($http, $messages, $messages),
        );
        $client->tracking()->get(TrackingNumber::fromString('5200000123456'));
        self::assertSame('', $http->requestAt(0)->getHeaderLine('Authorization'));
    }

    private function resource(FakeHttpClient $http): TrackingResource
    {
        $psr = new Psr17Factory();

        return new TrackingResource(new RequestExecutor(
            Environment::production(),
            $http,
            $psr,
            $psr,
            null,
        ));
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Tracking/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $file);
        }

        return $content;
    }
}
