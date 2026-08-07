<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\Exception\ValidationException;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Model\Shipment\SendingMethod;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\CustomAttributesInput;
use DevLancer\ShipX\Request\DimensionsInput;
use DevLancer\ShipX\Request\ParcelInput;
use DevLancer\ShipX\Request\ShipmentListOptions;
use DevLancer\ShipX\Request\WeightInput;
use DevLancer\ShipX\Resource\ShipmentsResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\PointName;
use DevLancer\ShipX\ValueObject\ShipmentId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ShipmentsResourceTest extends TestCase
{
    public function testCreateLockerShipmentSendsSingleRequest(): void
    {
        $http = new FakeHttpClient([new Response(201, [], self::fixture('create_created_response.json'))]);
        $shipment = $this->resource($http)->create(
            OrganizationId::fromInt(7),
            self::lockerRequest(),
        )->data;

        self::assertCount(1, $http->requests());
        self::assertSame('POST', $http->requestAt(0)->getMethod());
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/7/shipments',
            (string) $http->requestAt(0)->getUri(),
        );
        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame('inpost_locker_standard', $body['service']);
        self::assertIsArray($body['parcels']);
        self::assertTrue(array_is_list($body['parcels']));
        self::assertIsArray($body['custom_attributes']);
        self::assertSame('KRA012', $body['custom_attributes']['target_point']);
        self::assertIsArray($body['insurance']);
        self::assertEquals(25, $body['insurance']['amount']);
        self::assertSame('created', $shipment->status->value);
        self::assertNull($shipment->trackingNumber);
        self::assertSame(1001, $shipment->id->value);
    }

    public function testCreateCourierMultipack(): void
    {
        $http = new FakeHttpClient([new Response(201, [], self::fixture('create_created_response.json'))]);
        $request = new CreateShipmentRequest(
            service: Service::fromString('inpost_courier_standard'),
            parcels: [
                new ParcelInput(
                    id: 'pkg-1',
                    dimensions: new DimensionsInput('80', '360', '640'),
                    weight: new WeightInput('10'),
                ),
                new ParcelInput(
                    id: 'pkg-2',
                    dimensions: new DimensionsInput('100', '200', '300'),
                    weight: new WeightInput('5'),
                ),
            ],
            receiver: new PeerInput(
                firstName: 'Jan',
                lastName: 'Kowalski',
                phone: '111222333',
                address: new \DevLancer\ShipX\Model\Common\AddressInput(
                    street: 'Malborska',
                    buildingNumber: '1',
                    city: 'Kraków',
                    postCode: '31-209',
                    countryCode: 'PL',
                ),
            ),
        );
        $this->resource($http)->create(OrganizationId::fromInt(1), $request);
        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertIsArray($body['parcels']);
        self::assertCount(2, $body['parcels']);
        self::assertIsArray($body['parcels'][0]);
        self::assertSame('pkg-1', $body['parcels'][0]['id']);
        self::assertIsArray($body['parcels'][0]['dimensions']);
        self::assertSame('mm', $body['parcels'][0]['dimensions']['unit']);
    }

    public function testGetConfirmed(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('get_confirmed_response.json'))]);
        $shipment = $this->resource($http)->get(ShipmentId::fromInt(1001))->data;

        self::assertSame('5200000123456', $shipment->trackingNumber?->value);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/shipments/1001',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testListWithFilters(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $page = $this->resource($http)->list(
            OrganizationId::fromInt(1),
            new ShipmentListOptions(
                page: new Page(2, 10),
                status: ShipmentStatus::fromString('created'),
            ),
        )->data;

        self::assertCount(1, $page->items);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1/shipments?page=2&per_page=10&status=created',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testListOmitsPaginationWhenMissing(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $this->resource($http)->list(OrganizationId::fromInt(1));

        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1/shipments',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testCreateValidationFailed(): void
    {
        $body = self::errorFixture('validation_failed.json');
        $http = new FakeHttpClient([new Response(400, [], $body)]);

        try {
            $this->resource($http)->create(OrganizationId::fromInt(1), self::lockerRequest());
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame('createOrganizationShipmentV1', $exception->operationId);
            self::assertNotEmpty($exception->details);
        }
    }

    public function testGetNotFound(): void
    {
        $body = self::errorFixture('resource_not_found.json');
        $http = new FakeHttpClient([new Response(404, [], $body)]);

        try {
            $this->resource($http)->get(ShipmentId::fromInt(999));
            self::fail('Expected NotFoundException');
        } catch (NotFoundException $exception) {
            self::assertSame('getShipmentByIdV1', $exception->operationId);
        }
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

    private static function lockerRequest(): CreateShipmentRequest
    {
        return new CreateShipmentRequest(
            service: Service::fromString('inpost_locker_standard'),
            parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
            receiver: new PeerInput(
                firstName: 'Jan',
                lastName: 'Kowalski',
                email: 'test@inpost.pl',
                phone: '111222333',
            ),
            customAttributes: new CustomAttributesInput(
                targetPoint: PointName::fromString('KRA012'),
                sendingMethod: SendingMethod::fromString('dispatch_order'),
            ),
            insurance: Money::fromDecimalString('25.00'),
            cod: Money::fromDecimalString('12.50'),
            reference: 'ORDER-123',
        );
    }

    private static function fixture(string $file): string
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
