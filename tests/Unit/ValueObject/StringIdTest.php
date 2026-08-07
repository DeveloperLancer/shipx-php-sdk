<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\ValueObject;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\ValueObject\PointName;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use PHPUnit\Framework\TestCase;

final class StringIdTest extends TestCase
{
    public function testTrackingNumberTrimsAndAccepts(): void
    {
        $number = TrackingNumber::fromString(' 5200000123456 ');

        self::assertSame('5200000123456', $number->value);
    }

    public function testTrackingNumberRejectsEmpty(): void
    {
        $this->expectException(InvalidRequestException::class);
        TrackingNumber::fromString('   ');
    }

    public function testPointNameAcceptsTypicalCodes(): void
    {
        self::assertSame('KRA012', PointName::fromString('KRA012')->value);
        self::assertSame('POP-WAW364', PointName::fromString('POP-WAW364')->value);
    }
}
