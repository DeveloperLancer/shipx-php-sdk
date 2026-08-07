<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Http;

use DevLancer\ShipX\Http\ResponseHeaders;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ResponseHeadersTest extends TestCase
{
    public function testOmitsAuthorizationHeader(): void
    {
        $headers = ResponseHeaders::fromResponse(new Response(200, [
            'Authorization' => 'Bearer secret',
            'X-Request-ID' => 'req-1',
            'Content-Type' => 'application/json',
        ]));

        self::assertFalse($headers->has('Authorization'));
        self::assertSame(['req-1'], $headers->get('X-Request-ID'));
        self::assertSame(['application/json'], $headers->get('Content-Type'));
        self::assertArrayNotHasKey('authorization', $headers->all());
    }
}
