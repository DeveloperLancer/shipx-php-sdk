<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Resource\ServicesResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ServicesResourceTest extends TestCase
{
    public function testListHydratesNestedAdditionalServices(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture())]);
        $services = $this->resource($http)->list()->data;

        self::assertCount(2, $services);
        self::assertSame('inpost_locker_standard', $services[0]->id->value);
        self::assertCount(2, $services[0]->additionalServices);
        self::assertSame('insurance', $services[0]->additionalServices[0]->id);
        self::assertSame([], $services[1]->additionalServices);
        self::assertSame('', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://api-shipx-pl.easypack24.net/v1/services',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    private function resource(FakeHttpClient $http): ServicesResource
    {
        $psr = new Psr17Factory();

        return new ServicesResource(new RequestExecutor(
            Environment::production(),
            $http,
            $psr,
            $psr,
            null,
        ));
    }

    private static function fixture(): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Service/services.json');
        if ($content === false) {
            throw new RuntimeException('Unable to read services.json');
        }

        return $content;
    }
}
