<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Point\GeoPoint;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\PointListOptions;
use PHPUnit\Framework\TestCase;

final class PointListOptionsTest extends TestCase
{
    public function testBuildsCheckoutQuery(): void
    {
        $query = (new PointListOptions(
            page: new Page(1, 25),
            type: 'parcel_locker',
            paymentAvailable: true,
            location247: true,
            functions: ['parcel_send'],
            name: ['KRA01', 'KRA02'],
            fields: ['name', 'location'],
            relativePoint: new GeoPoint(52.123, 19.321),
            maxDistance: 10000,
            sortBy: 'distance_to_relative_point',
            sortOrder: 'asc',
        ))->toQuery();

        self::assertSame(1, $query['page']);
        self::assertSame(25, $query['per_page']);
        self::assertSame('parcel_locker', $query['type']);
        self::assertSame('true', $query['payment_available']);
        self::assertSame('true', $query['location_247']);
        self::assertSame('parcel_send', $query['functions']);
        self::assertSame('KRA01,KRA02', $query['name']);
        self::assertSame('name,location', $query['fields']);
        self::assertSame('52.123,19.321', $query['relative_point']);
        self::assertSame(10000, $query['max_distance']);
        self::assertSame('distance_to_relative_point', $query['sort_by']);
        self::assertSame('asc', $query['sort_order']);
    }

    public function testRejectsPerPageAbove500(): void
    {
        $this->expectException(InvalidRequestException::class);
        new PointListOptions(page: new Page(1, 501));
    }

    public function testRejectsMaxDistanceAboveLimit(): void
    {
        $this->expectException(InvalidRequestException::class);
        new PointListOptions(maxDistance: 50001);
    }
}
