<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Model\Label;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Label\LabelFormat;
use DevLancer\ShipX\Model\Label\LabelType;
use PHPUnit\Framework\TestCase;

final class LabelFormatTest extends TestCase
{
    public function testFromWireNormalizesCase(): void
    {
        self::assertSame('pdf', LabelFormat::fromWire('PDF')->toWire());
        self::assertSame('A6', LabelType::fromWire('A6')->toWire());
        self::assertSame('normal', LabelType::fromWire('NORMAL')->toWire());
    }

    public function testUnknownFormatRejected(): void
    {
        $this->expectException(InvalidRequestException::class);
        LabelFormat::fromWire('docx');
    }
}
