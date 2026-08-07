<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Http;

use DevLancer\ShipX\Http\ApiResponse;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ApiResponseTest extends TestCase
{
    public function testFromResponseCapturesRequestIdAndData(): void
    {
        $response = new Response(200, ['X-Request-ID' => 'req-1'], '{"ok":true}');
        $apiResponse = ApiResponse::fromResponse(['ok' => true], $response);

        self::assertSame(['ok' => true], $apiResponse->data);
        self::assertSame(200, $apiResponse->statusCode);
        self::assertSame('req-1', $apiResponse->requestId);
        self::assertTrue($apiResponse->headers->has('X-Request-ID'));
    }

    public function testEmptyRequestIdBecomesNull(): void
    {
        $apiResponse = ApiResponse::fromResponse(null, new Response(204));

        self::assertNull($apiResponse->requestId);
    }
}
