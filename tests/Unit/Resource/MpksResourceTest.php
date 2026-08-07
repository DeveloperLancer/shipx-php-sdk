<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\MpkListOptions;
use DevLancer\ShipX\Request\MpkWriteRequest;
use DevLancer\ShipX\Resource\MpksResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use DevLancer\ShipX\ValueObject\MpkId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MpksResourceTest extends TestCase
{
    #[Test]
    public function listReturnsPageResult(): void
    {
        $http = new FakeHttpClient([new Response(200, ['X-Request-ID' => 'req-1'], self::fixture('list.json'))]);
        $result = $this->resource($http)->list(OrganizationId::fromInt(1));

        self::assertSame(200, $result->statusCode);
        self::assertSame('req-1', $result->requestId);
        self::assertCount(1, $result->data->items);
        self::assertSame('Marketing', $result->data->items[0]->name);
        self::assertSame('Bearer test-token', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1/mpks',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    #[Test]
    public function listAddsPageAndSortQuery(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture('list.json'))]);
        $this->resource($http)->list(
            OrganizationId::fromInt(1),
            new MpkListOptions(page: new Page(2, 10), sortBy: 'name', sortOrder: 'asc'),
        );

        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1/mpks?page=2&per_page=10&sort_by=name&sort_order=asc',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    #[Test]
    public function createPostsNameAndDescription(): void
    {
        $http = new FakeHttpClient([new Response(201, [], self::fixture('create_response.json'))]);
        $result = $this->resource($http)->create(
            OrganizationId::fromInt(1),
            new MpkWriteRequest('Logistics', 'Logistics department'),
        );

        self::assertSame(201, $result->statusCode);
        self::assertSame(11, $result->data->id->value);
        self::assertSame('POST', $http->requestAt(0)->getMethod());
        $body = json_decode((string) $http->requestAt(0)->getBody(), true);
        self::assertSame(['name' => 'Logistics', 'description' => 'Logistics department'], $body);
    }

    #[Test]
    public function getAndUpdateUseMpkIdPath(): void
    {
        $http = new FakeHttpClient([
            new Response(200, [], self::fixture('get.json')),
            new Response(200, [], self::fixture('update_response.json')),
        ]);
        $resource = $this->resource($http);

        $got = $resource->get(MpkId::fromInt(10));
        self::assertSame('Marketing', $got->data->name);
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/mpks/10',
            (string) $http->requestAt(0)->getUri(),
        );

        $updated = $resource->update(
            MpkId::fromInt(10),
            new MpkWriteRequest('Marketing Renamed', 'Updated description'),
        );
        self::assertSame('Marketing Renamed', $updated->data->name);
        self::assertSame('PUT', $http->requestAt(1)->getMethod());
        self::assertSame(
            'https://sandbox-api-shipx-pl.easypack24.net/v1/mpks/10',
            (string) $http->requestAt(1)->getUri(),
        );
    }

    #[Test]
    public function writeRequestRejectsNameLongerThan255(): void
    {
        $this->expectException(InvalidRequestException::class);
        new MpkWriteRequest(str_repeat('a', 256), 'desc');
    }

    private function resource(FakeHttpClient $http): MpksResource
    {
        $psr = new Psr17Factory();

        return new MpksResource(new RequestExecutor(
            Environment::sandbox(),
            $http,
            $psr,
            $psr,
            StaticTokenProvider::fromString('test-token'),
        ));
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Mpk/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read fixture ' . $file);
        }

        return $content;
    }
}
