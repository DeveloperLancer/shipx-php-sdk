<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Common\AddressInput;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrderStatus;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\CreateDispatchOrderRequest;
use DevLancer\ShipX\Request\DispatchOrderListOptions;
use DevLancer\ShipX\Serialization\RequestNormalizer;
use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use PHPUnit\Framework\TestCase;

final class CreateDispatchOrderRequestTest extends TestCase
{
    public function testSerializesShipmentIdsAsIntegers(): void
    {
        $request = new CreateDispatchOrderRequest(
            shipments: [ShipmentId::fromInt(10), ShipmentId::fromInt(11)],
            address: new AddressInput(
                street: 'Malborska',
                buildingNumber: '130',
                city: 'Krakow',
                postCode: '31-209',
                countryCode: 'PL',
            ),
            name: 'Punkt',
            phone: '505404202',
            email: 'a@b.pl',
            comment: 'hello',
            officeHours: '8-16',
        );

        $payload = (new RequestNormalizer())->normalize($request);

        self::assertSame([10, 11], $payload['shipments']);
        self::assertIsArray($payload['address']);
        self::assertSame('Malborska', $payload['address']['street']);
        self::assertSame('Punkt', $payload['name']);
        self::assertSame('8-16', $payload['office_hours']);
    }

    public function testRejectsEmptyShipments(): void
    {
        $this->expectException(InvalidRequestException::class);
        new CreateDispatchOrderRequest(
            shipments: [],
            address: new AddressInput(city: 'Krakow'),
            name: 'Punkt',
            phone: '505404202',
        );
    }

    public function testRejectsBlankName(): void
    {
        $this->expectException(InvalidRequestException::class);
        new CreateDispatchOrderRequest(
            shipments: [ShipmentId::fromInt(1)],
            address: new AddressInput(city: 'Krakow'),
            name: '   ',
            phone: '505404202',
        );
    }

    public function testListOptionsBuildsCommaStatus(): void
    {
        $query = (new DispatchOrderListOptions(
            page: new Page(2, 10),
            status: [DispatchOrderStatus::fromString('new'), 'sent'],
            trackingNumber: TrackingNumber::fromString('5200000123456'),
        ))->toQuery();

        self::assertSame(2, $query['page']);
        self::assertSame(10, $query['per_page']);
        self::assertSame('new,sent', $query['status']);
        self::assertSame('5200000123456', $query['tracking_number']);
    }
}
