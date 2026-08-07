<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Internal;

use DevLancer\ShipX\Internal\ContentDispositionParser;
use DevLancer\ShipX\Internal\QueryString;
use PHPUnit\Framework\TestCase;

final class QueryStringTest extends TestCase
{
    public function testEncodesListWithEmptyBrackets(): void
    {
        $query = QueryString::build([
            'shipment_ids' => [1, 2],
            'format' => 'pdf',
            'type' => null,
        ]);

        self::assertSame('shipment_ids%5B%5D=1&shipment_ids%5B%5D=2&format=pdf', $query);
    }

    public function testContentDispositionFilename(): void
    {
        self::assertSame('label.pdf', ContentDispositionParser::filename('attachment; filename="label.pdf"'));
        self::assertSame('etykieta.pdf', ContentDispositionParser::filename("attachment; filename*=UTF-8''etykieta.pdf"));
        self::assertNull(ContentDispositionParser::filename(null));
    }
}
