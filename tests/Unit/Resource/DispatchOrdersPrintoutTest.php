<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Request\DispatchOrderPrintoutOptions;
use DevLancer\ShipX\Resource\DispatchOrdersResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\DispatchOrderId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class DispatchOrdersPrintoutTest extends TestCase
{
    public function testDownloadPrintout(): void
    {
        $pdf = "%PDF-1.4\n%test";
        $http = new FakeHttpClient([
            new Response(200, ['Content-Type' => 'application/pdf'], $pdf),
        ]);
        $label = $this->resource($http)->downloadPrintout(
            DispatchOrderId::fromInt(501),
            new DispatchOrderPrintoutOptions(),
        )->data;

        self::assertSame('Bearer test-token', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/dispatch_orders/501/printout?format=Pdf',
            (string) $http->requestAt(0)->getUri(),
        );
        self::assertSame($pdf, $label->content);
        self::assertSame('pdf', $label->kind->value);
    }

    public function testDownloadPrintoutsUsesShipmentIdsQuery(): void
    {
        $http = new FakeHttpClient([
            new Response(200, ['Content-Type' => 'application/zip'], "PK\x03\x04"),
        ]);
        $this->resource($http)->downloadPrintouts(
            OrganizationId::fromInt(7),
            shipmentIds: [ShipmentId::fromInt(123), ShipmentId::fromInt(124)],
        );

        $uri = (string) $http->requestAt(0)->getUri();
        self::assertStringContainsString('/organizations/7/dispatch_orders/printouts', $uri);
        self::assertStringContainsString('shipment_ids%5B%5D=123', $uri);
        self::assertStringContainsString('shipment_ids%5B%5D=124', $uri);
        self::assertStringContainsString('format=Pdf', $uri);
    }

    public function testDownloadPrintoutsUsesDispatchOrderIdsQuery(): void
    {
        $http = new FakeHttpClient([
            new Response(200, ['Content-Type' => 'application/pdf'], "%PDF-1.4\n"),
        ]);
        $this->resource($http)->downloadPrintouts(
            OrganizationId::fromInt(7),
            dispatchOrderIds: [DispatchOrderId::fromInt(501), DispatchOrderId::fromInt(502)],
        );

        $uri = (string) $http->requestAt(0)->getUri();
        self::assertStringContainsString('dispatch_order_id%5B%5D=501', $uri);
        self::assertStringContainsString('dispatch_order_id%5B%5D=502', $uri);
        self::assertStringContainsString('format=Pdf', $uri);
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
}
