<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\ValueObject;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testNormalizesSingleFractionalDigit(): void
    {
        $money = Money::fromDecimalString('12.5');

        self::assertSame('12.50', $money->amount);
        self::assertSame('PLN', $money->currency);
        self::assertSame(1250, $money->minorUnits());
        self::assertSame(12.5, $money->amountAsNumber());
    }

    public function testRejectsTooManyFractionalDigits(): void
    {
        $this->expectException(InvalidRequestException::class);
        Money::fromDecimalString('12.555');
    }

    public function testFromApiAcceptsFloat(): void
    {
        $money = Money::fromApi(12.5, 'pln');

        self::assertSame('12.50', $money->amount);
        self::assertSame('PLN', $money->currency);
    }

    public function testJsonSerializeEmitsNumberAmount(): void
    {
        self::assertSame(
            ['amount' => 12.5, 'currency' => 'PLN'],
            Money::fromDecimalString('12.50')->jsonSerialize(),
        );
    }
}
