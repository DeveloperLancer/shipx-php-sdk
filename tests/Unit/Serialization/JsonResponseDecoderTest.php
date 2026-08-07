<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Serialization;

use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Serialization\JsonResponseDecoder;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class JsonResponseDecoderTest extends TestCase
{
    public function testDecodeObjectSuccess(): void
    {
        $decoder = new JsonResponseDecoder();
        $decoded = $decoder->decodeObject(new Response(200, [], '{"id":1}'), 'getOrganizationByIdV1');

        self::assertSame(['id' => 1], $decoded);
    }

    public function testDecodeListSuccess(): void
    {
        $decoder = new JsonResponseDecoder();
        $decoded = $decoder->decodeList(new Response(200, [], '[1,2]'), 'getServicesV1');

        self::assertSame([1, 2], $decoded);
    }

    public function testEmpty204ReturnsNull(): void
    {
        $decoder = new JsonResponseDecoder();

        self::assertNull($decoder->decodeObject(new Response(204), 'deleteShipmentV1'));
    }

    public function testErrorStatusThrowsApiException(): void
    {
        $decoder = new JsonResponseDecoder();
        $body = '{"status":404,"error":"resource_not_found","description":"Missing"}';

        $this->expectException(NotFoundException::class);
        $decoder->decodeObject(new Response(404, [], $body), 'getShipmentByIdV1');
    }

    public function testInvalidJsonThrowsMappingException(): void
    {
        $decoder = new JsonResponseDecoder();

        $this->expectException(ResponseMappingException::class);
        $decoder->decodeObject(new Response(200, [], '{'), 'getOrganizationsV1');
    }
}
