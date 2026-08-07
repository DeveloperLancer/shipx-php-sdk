<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\InvalidActionException;
use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Label\LabelBulkMethod;
use DevLancer\ShipX\Model\Label\LabelFormat;
use DevLancer\ShipX\Model\Label\LabelType;
use DevLancer\ShipX\Request\LabelDownloadOptions;
use DevLancer\ShipX\Resource\LabelsResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LabelsResourceTest extends TestCase
{
    public function testDownloadPdfSendsAcceptAndFormat(): void
    {
        $body = self::labelFixture('sample.pdf');
        $http = new FakeHttpClient([
            new Response(200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="label.pdf"',
            ], $body),
        ]);
        $label = $this->resource($http)->download(ShipmentId::fromInt(1001))->data;

        self::assertCount(1, $http->requests());
        self::assertSame('*/*', $http->requestAt(0)->getHeaderLine('Accept'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/shipments/1001/label?format=pdf',
            (string) $http->requestAt(0)->getUri(),
        );
        self::assertSame('pdf', $label->kind->value);
        self::assertSame('label.pdf', $label->filename);
        self::assertSame($body, $label->content);
    }

    public function testDownloadIncludesTypeWhenSet(): void
    {
        $http = new FakeHttpClient([
            new Response(200, ['Content-Type' => 'application/pdf'], self::labelFixture('sample.pdf')),
        ]);
        $this->resource($http)->download(
            ShipmentId::fromInt(1),
            new LabelDownloadOptions(LabelFormat::zpl(), LabelType::dpi300()),
        );

        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/shipments/1/label?format=zpl&type=dpi300',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    public function testDownloadManyGetEncodesShipmentIds(): void
    {
        $http = new FakeHttpClient([
            new Response(200, ['Content-Type' => 'application/zip'], self::labelFixture('sample.zip.bin')),
        ]);
        $label = $this->resource($http)->downloadMany(
            OrganizationId::fromInt(7),
            [ShipmentId::fromInt(1), ShipmentId::fromInt(2)],
        )->data;

        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/7/shipments/labels?format=pdf&shipment_ids%5B%5D=1&shipment_ids%5B%5D=2',
            (string) $http->requestAt(0)->getUri(),
        );
        self::assertSame('zip', $label->kind->value);
    }

    public function testDownloadManyPostSendsJsonBody(): void
    {
        $http = new FakeHttpClient([
            new Response(200, ['Content-Type' => 'application/pdf'], self::labelFixture('sample.pdf')),
        ]);
        $this->resource($http)->downloadMany(
            OrganizationId::fromInt(7),
            [ShipmentId::fromInt(10), ShipmentId::fromInt(11)],
            new LabelDownloadOptions(LabelFormat::pdf()),
            LabelBulkMethod::post(),
        );

        self::assertSame('POST', $http->requestAt(0)->getMethod());
        self::assertSame('*/*', $http->requestAt(0)->getHeaderLine('Accept'));
        $payload = json_decode((string) $http->requestAt(0)->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($payload);
        self::assertSame('pdf', $payload['format']);
        self::assertIsArray($payload['shipment_ids']);
        self::assertSame([10, 11], $payload['shipment_ids']);
        self::assertArrayNotHasKey('type', $payload);
    }

    public function testRejectsMoreThanHundredIdsWithoutHttp(): void
    {
        $http = new FakeHttpClient([]);
        $ids = [];
        for ($i = 1; $i <= 101; ++$i) {
            $ids[] = ShipmentId::fromInt($i);
        }

        try {
            $this->resource($http)->downloadMany(OrganizationId::fromInt(1), $ids);
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException) {
            self::assertCount(0, $http->requests());
        }
    }

    public function testRejectsEmptyIdsWithoutHttp(): void
    {
        $http = new FakeHttpClient([]);
        $this->expectException(InvalidRequestException::class);
        $this->resource($http)->downloadMany(OrganizationId::fromInt(1), []);
    }

    public function testInvalidActionMapsToException(): void
    {
        $body = self::errorFixture('invalid_action.json');
        $http = new FakeHttpClient([new Response(400, [], $body)]);

        try {
            $this->resource($http)->download(ShipmentId::fromInt(1));
            self::fail('Expected InvalidActionException');
        } catch (InvalidActionException $exception) {
            self::assertSame('getShipmentLabelV1', $exception->operationId);
        }
    }

    private function resource(FakeHttpClient $http): LabelsResource
    {
        $psr = new Psr17Factory();

        return new LabelsResource(new RequestExecutor(
            Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function labelFixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Label/' . $file);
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
