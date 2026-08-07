<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\ValueObject;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use PHPUnit\Framework\TestCase;

final class IntIdTest extends TestCase
{
    public function testAcceptsPositiveInteger(): void
    {
        $id = OrganizationId::fromInt(1);

        self::assertSame(1, $id->value);
        self::assertSame('1', (string) $id);
        self::assertTrue($id->equals(OrganizationId::fromInt(1)));
        self::assertFalse($id->equals(ShipmentId::fromInt(1)));
    }

    public function testRejectsZero(): void
    {
        $this->expectException(InvalidRequestException::class);
        OrganizationId::fromInt(0);
    }

    public function testRejectsNegative(): void
    {
        $this->expectException(InvalidRequestException::class);
        OrganizationId::fromInt(-1);
    }
}
