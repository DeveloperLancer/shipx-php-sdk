<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\BadRequestException;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Exception\InvalidActionException;
use DevLancer\ShipX\Http\HttpClientDependencies;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Request\BulkBuyShipmentsRequest;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\ParcelInput;
use DevLancer\ShipX\Request\SelectOffersBulkRequest;
use DevLancer\ShipX\Request\ShipmentOfferSelection;
use DevLancer\ShipX\Request\UpdateShipmentRequest;
use DevLancer\ShipX\Resource\ShipmentsResource;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\OfferId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ShipmentsResourceAdvancedTest extends TestCase
{
    public function testCreateOfferModeOmitsService(): void
    {
        $http = new FakeHttpClient([new Response(201, [], self::shipmentFixture('offers_prepared.json'))]);
        $shipment = $this->resource($http)->create(
            OrganizationId::fromInt(7),
            new CreateShipmentRequest(
                parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
                receiver: new PeerInput(firstName: 'Jan', lastName: 'Kowalski', phone: '111222333', email: 'a@b.pl'),
            ),
        )->data;

        self::assertCount(1, $http->requests());
        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertArrayNotHasKey('service', $body);
        self::assertSame('offers_prepared', $shipment->status->value);
        self::assertCount(1, $shipment->offers);
        self::assertSame('inpost_locker_standard', $shipment->offers[0]->service?->value);
        self::assertSame('inpost_locker', $shipment->offers[0]->carrier);
    }

    public function testUpdatePut(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::shipmentFixture('update_response.json'))]);
        $this->resource($http)->update(
            ShipmentId::fromInt(1001),
            new UpdateShipmentRequest(reference: 'REFRESHED'),
        );

        self::assertSame('PUT', $http->requestAt(0)->getMethod());
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/shipments/1001',
            (string) $http->requestAt(0)->getUri(),
        );
        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame('REFRESHED', $body['reference']);
    }

    public function testCancelReturns204(): void
    {
        $http = new FakeHttpClient([new Response(204)]);
        $result = $this->resource($http)->cancel(ShipmentId::fromInt(1001));

        self::assertSame('DELETE', $http->requestAt(0)->getMethod());
        self::assertSame(204, $result->statusCode);
        self::assertCount(1, $http->requests());
    }

    public function testCancelInvalidAction(): void
    {
        $body = self::errorFixture('invalid_action.json');
        $http = new FakeHttpClient([new Response(400, [], $body)]);

        $this->expectException(InvalidActionException::class);
        $this->resource($http)->cancel(ShipmentId::fromInt(1001));
    }

    public function testSelectOfferSendsIntegerOfferId(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::shipmentFixture('select_offer_response.json'))]);
        $shipment = $this->resource($http)->selectOffer(
            ShipmentId::fromInt(1001),
            OfferId::fromInt(203),
        )->data;

        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame(['offer_id' => 203], $body);
        self::assertSame('offer_selected', $shipment->status->value);
        self::assertSame(203, $shipment->selectedOffer?->id->value);
    }

    public function testBuy(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::shipmentFixture('buy_response.json'))]);
        $shipment = $this->resource($http)->buy(ShipmentId::fromInt(1001))->data;

        self::assertSame('POST', $http->requestAt(0)->getMethod());
        self::assertStringEndsWith('/shipments/1001/buy', (string) $http->requestAt(0)->getUri());
        self::assertSame('confirmed', $shipment->status->value);
    }

    public function testOfferExpired(): void
    {
        $http = new FakeHttpClient([new Response(400, [], self::errorFixture('offer_expired.json'))]);
        try {
            $this->resource($http)->selectOffer(ShipmentId::fromInt(1), OfferId::fromInt(9));
            self::fail('Expected BadRequestException');
        } catch (BadRequestException $exception) {
            self::assertSame('offer_expired', $exception->error);
        }
    }

    public function testBulkSelectAndBuyReturn204(): void
    {
        $http = new FakeHttpClient([new Response(204), new Response(204)]);
        $resource = $this->resource($http);
        $selection = new SelectOffersBulkRequest([
            new ShipmentOfferSelection(1, ShipmentId::fromInt(235), OfferId::fromInt(284)),
        ]);

        $select = $resource->selectOffers(OrganizationId::fromInt(7), $selection);
        self::assertSame(204, $select->statusCode);
        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertArrayHasKey('shipments', $body);
        self::assertIsArray($body['shipments']);
        self::assertIsArray($body['shipments'][0]);
        self::assertSame(235, $body['shipments'][0]['shipment_id']);
        self::assertSame(284, $body['shipments'][0]['offer_id']);

        $buy = $resource->bulkBuy(OrganizationId::fromInt(7), new BulkBuyShipmentsRequest($selection->shipments));
        self::assertSame(204, $buy->statusCode);
    }

    public function testCreatePublicRejectsBatches(): void
    {
        $http = new FakeHttpClient([]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttpPublic(
            Environment::sandbox(),
            new HttpClientDependencies($http, $messages, $messages),
        );

        $this->expectException(ConfigurationException::class);
        $client->batches();
    }

    private function resource(FakeHttpClient $http): ShipmentsResource
    {
        $psr = new Psr17Factory();

        return new ShipmentsResource(new RequestExecutor(
            Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function shipmentFixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Shipment/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $file);
        }

        return $content;
    }

    private static function errorFixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $file);
        }

        return $content;
    }
}
