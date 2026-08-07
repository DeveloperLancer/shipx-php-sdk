<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Resource;

use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Request\StatusListOptions;
use DevLancer\ShipX\Resource\StatusesResource;
use DevLancer\ShipX\Tests\Support\FakeHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class StatusesResourceTest extends TestCase
{
    public function testListHydratesRootArray(): void
    {
        $http = new FakeHttpClient([new Response(200, [], self::fixture())]);
        $statuses = $this->resource($http)->list(
            new StatusListOptions(lang: 'en_GB', shipmentType: Service::fromString('inpost_locker_standard')),
        )->data;

        self::assertCount(2, $statuses);
        self::assertSame('ready_to_pickup', $statuses[0]->name->value);
        self::assertSame('Ready for pickup', $statuses[0]->title);
        self::assertSame('', $http->requestAt(0)->getHeaderLine('Authorization'));
        self::assertSame(
            'https://api-shipx-pl.easypack24.net/v1/statuses?lang=en_GB&shipment_type=inpost_locker_standard',
            (string) $http->requestAt(0)->getUri(),
        );
    }

    private function resource(FakeHttpClient $http): StatusesResource
    {
        $psr = new Psr17Factory();

        return new StatusesResource(new RequestExecutor(
            Environment::production(),
            $http,
            $psr,
            $psr,
            null,
        ));
    }

    private static function fixture(): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Status/statuses_en.json');
        if ($content === false) {
            throw new RuntimeException('Unable to read statuses_en.json');
        }

        return $content;
    }
}
