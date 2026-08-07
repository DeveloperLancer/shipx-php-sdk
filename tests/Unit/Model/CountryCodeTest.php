<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Model;

use DevLancer\ShipX\Model\CountryCode;
use PHPUnit\Framework\TestCase;

final class CountryCodeTest extends TestCase
{
    public function testKnownValuesArePublic(): void
    {
        self::assertContains('PL', CountryCode::knownValues());
    }

    public function testKnownPolishCode(): void
    {
        $code = CountryCode::fromString('PL');

        self::assertTrue($code->isKnown());
        self::assertSame('PL', (string) $code);
    }

    public function testUnknownCodeIsKept(): void
    {
        $code = CountryCode::fromString('XX');

        self::assertFalse($code->isKnown());
        self::assertSame('XX', $code->value);
        self::assertNull($code->knownValue());
    }
}
