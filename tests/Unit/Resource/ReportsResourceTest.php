<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DateTimeImmutable;
use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Exception\ValidationException;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Report\CodReportFormat;
use DevLancer\ShipX\Request\CodReportOptions;
use DevLancer\ShipX\Resource\ReportsResource;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\OrganizationId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ReportsResourceTest extends TestCase
{
    #[Test]
    public function codDownloadsBinaryWithRequiredQuery(): void
    {
        $body = self::fixture('cod_sample.csv');
        $http = new FakeHttpClient([new Response(200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="cod.csv"',
            'X-Request-ID' => 'req-cod',
        ], $body)]);

        $result = $this->resource($http)->cod(
            OrganizationId::fromInt(1),
            new CodReportOptions(
                new DateTimeImmutable('2024-01-01'),
                new DateTimeImmutable('2024-01-31'),
                CodReportFormat::csv(),
            ),
        );

        self::assertSame(200, $result->statusCode);
        self::assertSame('req-cod', $result->requestId);
        self::assertSame($body, $result->data->content);
        self::assertSame('text/csv', $result->data->contentType);
        self::assertSame('cod.csv', $result->data->filename);
        self::assertSame('*/*', $http->requestAt(0)->getHeaderLine('Accept'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1/reports/cod?start_date=2024-01-01&end_date=2024-01-31&format=csv',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    #[Test]
    public function codErrorJsonMapsToApiException(): void
    {
        $error = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/validation_failed.json');
        if ($error === false) {
            throw new RuntimeException('Unable to read validation_failed.json');
        }
        $http = new FakeHttpClient([new Response(400, ['Content-Type' => 'application/json'], $error)]);

        $this->expectException(ValidationException::class);
        $this->resource($http)->cod(
            OrganizationId::fromInt(1),
            new CodReportOptions(
                new DateTimeImmutable('2024-01-01'),
                new DateTimeImmutable('2024-01-31'),
                CodReportFormat::csv(),
            ),
        );
    }

    #[Test]
    public function createPublicCannotAccessReports(): void
    {
        $client = ShipXClient::createPublic(Environment::sandbox());
        $this->expectException(ConfigurationException::class);
        $client->reports();
    }

    #[Test]
    public function createPublicCannotAccessMpks(): void
    {
        $client = ShipXClient::createPublic(Environment::sandbox());
        $this->expectException(ConfigurationException::class);
        $client->mpks();
    }

    private function resource(FakeHttpClient $http): ReportsResource
    {
        $psr = new Psr17Factory();

        return new ReportsResource(new RequestExecutor(
            Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Report/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read fixture ' . $file);
        }

        return $content;
    }
}
