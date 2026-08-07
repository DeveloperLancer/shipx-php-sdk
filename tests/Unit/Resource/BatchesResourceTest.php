<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Request\BatchShipmentInput;
use DevLancer\ShipX\Request\CreateBatchRequest;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\ParcelInput;
use DevLancer\ShipX\Resource\BatchesResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\BatchId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BatchesResourceTest extends TestCase
{
    public function testCreateAndGet(): void
    {
        $payload = self::fixture('create_response.json');
        $http = new FakeHttpClient([
            new Response(201, [], $payload),
            new Response(200, [], $payload),
        ]);
        $resource = $this->resource($http);

        $batch = $resource->create(
            OrganizationId::fromInt(7),
            new CreateBatchRequest([
                new BatchShipmentInput(
                    1,
                    new CreateShipmentRequest(
                        parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
                        service: Service::fromString('inpost_locker_standard'),
                        receiver: new PeerInput(companyName: 'Acme', phone: '888888888', email: 'a@b.pl'),
                    ),
                ),
            ]),
        )->data;

        self::assertSame(77, $batch->id->value);
        self::assertCount(2, $batch->shipments);
        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertArrayHasKey('shipments', $body);
        self::assertIsArray($body['shipments']);
        self::assertIsArray($body['shipments'][0]);
        self::assertSame(1, $body['shipments'][0]['id']);
        self::assertSame('inpost_locker_standard', $body['shipments'][0]['service']);

        $fetched = $resource->get(BatchId::fromInt(77))->data;
        self::assertSame(77, $fetched->id->value);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/batches/77',
            (string) $http->requestAt(1)->getUri(),
        );
    }

    private function resource(FakeHttpClient $http): BatchesResource
    {
        $psr = new Psr17Factory();

        return new BatchesResource(new RequestExecutor(
            Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Batch/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $file);
        }

        return $content;
    }
}
