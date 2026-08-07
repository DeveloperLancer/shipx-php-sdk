<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Http;

use DevLancer\ShipX\Exception\SerializationException;
use DevLancer\ShipX\Http\Body\JsonRequestBodyEncoder;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\TestCase;

final class JsonRequestBodyEncoderTest extends TestCase
{
    public function testEncodesArrayAsJsonStream(): void
    {
        $encoder = new JsonRequestBodyEncoder(new Psr17Factory());
        $stream = $encoder->encode(['a' => 1]);

        self::assertSame('{"a":1}', (string) $stream);
    }

    public function testRejectsNonEncodablePayload(): void
    {
        $encoder = new JsonRequestBodyEncoder(new Psr17Factory());

        $this->expectException(SerializationException::class);
        $encoder->encode(['bad' => NAN]);
    }
}
