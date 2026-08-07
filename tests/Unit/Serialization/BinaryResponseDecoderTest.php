<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Serialization;

use DevLancer\ShipX\Exception\InvalidActionException;
use DevLancer\ShipX\Model\Label\LabelFormat;
use DevLancer\ShipX\Model\Label\LabelPayloadKind;
use DevLancer\ShipX\Serialization\BinaryResponseDecoder;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BinaryResponseDecoderTest extends TestCase
{
    public function testDetectsPdfFromMagic(): void
    {
        $body = self::fixture('sample.pdf');
        $label = (new BinaryResponseDecoder())->decode(
            new Response(200, ['Content-Type' => 'application/pdf'], $body),
            'getShipmentLabelV1',
            LabelFormat::pdf(),
            null,
        );

        self::assertSame($body, $label->content);
        self::assertSame('application/pdf', $label->contentType);
        self::assertSame('pdf', $label->kind->value);
        self::assertNull($label->filename);
    }

    public function testDetectsZipAndFilename(): void
    {
        $body = self::fixture('sample.zip.bin');
        $label = (new BinaryResponseDecoder())->decode(
            new Response(200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="labels.zip"',
            ], $body),
            'getOrganizationShipmentLabelsV1',
            LabelFormat::pdf(),
            null,
        );

        self::assertSame('zip', $label->kind->value);
        self::assertSame('labels.zip', $label->filename);
    }

    public function testZplFallbackUsesRequestedFormat(): void
    {
        $body = self::fixture('sample.zpl.txt');
        $label = (new BinaryResponseDecoder())->decode(
            new Response(200, ['Content-Type' => 'text/plain'], $body),
            'getShipmentLabelV1',
            LabelFormat::zpl(),
            null,
        );

        self::assertSame(LabelPayloadKind::zpl()->value, $label->kind->value);
    }

    public function testErrorJsonThrowsInvalidAction(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/invalid_action.json');
        if ($body === false) {
            throw new RuntimeException('Unable to read invalid_action.json');
        }

        $this->expectException(InvalidActionException::class);
        (new BinaryResponseDecoder())->decode(
            new Response(400, ['Content-Type' => 'application/json'], $body),
            'getShipmentLabelV1',
            LabelFormat::pdf(),
            null,
        );
    }

    public function testDecodeBinaryReturnsDownloadedReport(): void
    {
        $body = "shipment_id,amount\n1,10.00\n";
        $report = (new BinaryResponseDecoder())->decodeBinary(
            new Response(200, [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="cod.csv"',
            ], $body),
            'getOrganizationCodReportV1',
        );

        self::assertSame($body, $report->content);
        self::assertSame('text/csv', $report->contentType);
        self::assertSame('cod.csv', $report->filename);
    }

    public function testDecodeBinaryErrorJsonThrows(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/invalid_action.json');
        if ($body === false) {
            throw new RuntimeException('Unable to read invalid_action.json');
        }

        $this->expectException(InvalidActionException::class);
        (new BinaryResponseDecoder())->decodeBinary(
            new Response(400, ['Content-Type' => 'application/json'], $body),
            'getOrganizationCodReportV1',
        );
    }

    private static function fixture(string $file): string
    {
        $content = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Label/' . $file);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $file);
        }

        return $content;
    }
}
