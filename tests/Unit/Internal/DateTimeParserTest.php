<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Internal;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Internal\DateTimeParser;
use PHPUnit\Framework\TestCase;

final class DateTimeParserTest extends TestCase
{
    public function testParsesOffsetDateTime(): void
    {
        $date = DateTimeParser::parse('2024-06-15T12:30:00+02:00');

        self::assertSame('2024-06-15T12:30:00+02:00', $date->format('Y-m-d\TH:i:sP'));
        self::assertSame('+02:00', $date->getTimezone()->getName());
    }

    public function testRejectsMissingOffset(): void
    {
        $this->expectException(ResponseMappingException::class);
        DateTimeParser::parse('2024-06-15T12:30:00');
    }
}
