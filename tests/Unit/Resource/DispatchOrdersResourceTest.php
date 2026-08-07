<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\BadRequestException;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Http\HttpClientDependencies;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Common\AddressInput;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrderStatus;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\CreateDispatchOrderRequest;
use DevLancer\ShipX\Request\DispatchOrderListOptions;
use DevLancer\ShipX\Resource\DispatchOrdersResource;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\DispatchOrderId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DispatchOrdersResourceTest extends TestCase
{
    public function testCreateSendsBearerAndIntegerShipmentIds(): void
    {
        $http = new FakeHttpClient([new Response(201, ['X-Request-ID' => 'req-do'], self::fixture('create_response.json'))]);
        $result = $this->resource($http)->create(
            OrganizationId::fromInt(7),
            new CreateDispatchOrderRequest(
                shipments: [ShipmentId::fromInt(1001), ShipmentId::fromInt(1002)],
                address: new AddressInput(
                    street: 'Malborska',
                    buildingNumber: '130',
                    city: 'Krakow',
                    postCode: '31-209',
                    countryCode: 'PL',
                ),
                name: 'Punkt odbioru',
                phone: '505404202',
            ),
        );

        self::assertCount(1, $http->requests());
        self::assertSame('Bearer test-token', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/7/dispatch_orders',
            (string) $http->requestAt(0)->getUri(),
        );
        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame([1001, 1002], $body['shipments']);
        self::assertSame(501, $result->data->id->value);
        self::assertSame('new', $result->data->status->value);
        self::assertNull($result->data->externalId);
        self::assertSame('req-do', $result->requestId);
    }

    public function testGetHydratesExternalIdAndMixedShipments(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('get_with_external_id.json'))]);
        $order = $this->resource($http)->get(DispatchOrderId::fromInt(501))->data;

        self::assertSame('DO-EXT-999', $order->externalId);
        self::assertSame('sent', $order->status->value);
        self::assertCount(2, $order->shipments);
        self::assertSame(1001, $order->shipments[0]->id->value);
        self::assertSame('5200000123456', $order->shipments[0]->trackingNumber?->value);
        self::assertSame(1002, $order->shipments[1]->id->value);
        self::assertCount(1, $order->comments);
        self::assertSame(['new', 'sent'], $order->statuses);
    }

    public function testListBuildsStatusFilter(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $page = $this->resource($http)->list(
            OrganizationId::fromInt(7),
            new DispatchOrderListOptions(
                page: new Page(1, 20),
                status: [DispatchOrderStatus::fromString('new'), DispatchOrderStatus::fromString('sent')],
            ),
        )->data;

        self::assertCount(1, $page->items);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/7/dispatch_orders?page=1&per_page=20&status=new%2Csent',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testDeleteReturnsNullDataOn204(): void
    {
        $http = new FakeHttpClient([new Response(204, ['X-Request-ID' => 'del-1'])]);
        $result = $this->resource($http)->delete(DispatchOrderId::fromInt(501));

        self::assertCount(1, $http->requests());
        self::assertSame('DELETE', $http->requestAt(0)->getMethod());
        self::assertSame(204, $result->statusCode);
        self::assertSame('del-1', $result->requestId);
    }

    public function testCommentMutations(): void
    {
        $http = new FakeHttpClient([
            new Response(200, [], self::fixture('comment_response.json')),
            new Response(200, [], self::fixture('comment_response.json')),
            new Response(204),
        ]);
        $resource = $this->resource($http);
        $org = OrganizationId::fromInt(7);
        $id = DispatchOrderId::fromInt(501);

        $added = $resource->addComment($org, $id, 'Zaktualizowany komentarz')->data;
        self::assertSame(9, $added->id);
        self::assertSame('Zaktualizowany komentarz', $added->comment);

        $body = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        self::assertSame(['comment' => 'Zaktualizowany komentarz'], $body);
        self::assertStringEndsWith('/organizations/7/dispatch_orders/501/comment', (string) $http->requestAt(0)->getUri());

        $updated = $resource->updateComment($org, $id, 'Zaktualizowany komentarz')->data;
        self::assertSame('Zaktualizowany komentarz', $updated->comment);
        self::assertSame('PUT', $http->requestAt(1)->getMethod());

        $deleted = $resource->deleteComment($org, $id);
        self::assertSame(204, $deleted->statusCode);
        self::assertSame('DELETE', $http->requestAt(2)->getMethod());
    }

    public function testAlreadyDispatchedError(): void
    {
        $http = new FakeHttpClient([new Response(400, [], self::errorFixture('already_dispatched.json'))]);
        try {
            $this->resource($http)->create(
                OrganizationId::fromInt(1),
                new CreateDispatchOrderRequest(
                    shipments: [ShipmentId::fromInt(1)],
                    address: new AddressInput(city: 'Krakow'),
                    name: 'A',
                    phone: '111',
                ),
            );
            self::fail('Expected BadRequestException');
        } catch (BadRequestException $exception) {
            self::assertSame('already_dispatched', $exception->error);
        }
    }

    public function testVariousTypesOfCarrieTypoPreserved(): void
    {
        $http = new FakeHttpClient([new Response(400, [], self::errorFixture('various_types_of_carrie.json'))]);
        try {
            $this->resource($http)->create(
                OrganizationId::fromInt(1),
                new CreateDispatchOrderRequest(
                    shipments: [ShipmentId::fromInt(1), ShipmentId::fromInt(2)],
                    address: new AddressInput(city: 'Krakow'),
                    name: 'A',
                    phone: '111',
                ),
            );
            self::fail('Expected BadRequestException');
        } catch (BadRequestException $exception) {
            self::assertSame('various_types_of_carrie', $exception->error);
        }
    }

    public function testCreatePublicRejectsDispatchOrders(): void
    {
        $http = new FakeHttpClient([]);
        $messages = new Psr17Factory();
        $client = ShipXClient::withHttpPublic(
            Environment::sandbox(),
            new HttpClientDependencies($http, $messages, $messages),
        );

        $this->expectException(ConfigurationException::class);
        $client->dispatchOrders();
    }

    private function resource(FakeHttpClient $http): DispatchOrdersResource
    {
        $psr = new Psr17Factory();

        return new DispatchOrdersResource(new RequestExecutor(
            Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/DispatchOrder/' . $file);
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
