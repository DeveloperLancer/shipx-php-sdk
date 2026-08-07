<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\DimensionsInput;
use DevLancer\ShipX\Request\ParcelInput;
use DevLancer\ShipX\Request\WeightInput;
use DevLancer\ShipX\Serialization\RequestNormalizer;
use DevLancer\ShipX\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class CreateShipmentRequestTest extends TestCase
{
    public function testRejectsEmptyParcels(): void
    {
        $this->expectException(InvalidRequestException::class);
        new CreateShipmentRequest(
            service: Service::fromString('inpost_locker_standard'),
            parcels: [],
            receiver: new PeerInput(phone: '111222333'),
        );
    }

    public function testRejectsMissingReceiverWhenNotReturn(): void
    {
        $this->expectException(InvalidRequestException::class);
        new CreateShipmentRequest(
            service: Service::fromString('inpost_locker_standard'),
            parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
        );
    }

    public function testSerializesMoneyAsNumberAndParcelsAsArray(): void
    {
        $request = new CreateShipmentRequest(
            service: Service::fromString('inpost_locker_standard'),
            parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
            receiver: new PeerInput(firstName: 'Jan', lastName: 'Kowalski', email: 'a@b.pl', phone: '111222333'),
            insurance: Money::fromDecimalString('25.00'),
            cod: Money::fromDecimalString('12.50'),
            reference: 'ORDER-123',
        );

        $normalized = (new RequestNormalizer())->normalize($request);

        self::assertSame('inpost_locker_standard', $normalized['service']);
        self::assertIsArray($normalized['parcels']);
        self::assertTrue(array_is_list($normalized['parcels']));
        self::assertIsArray($normalized['parcels'][0]);
        self::assertSame('small', $normalized['parcels'][0]['template']);
        self::assertIsArray($normalized['insurance']);
        self::assertSame(25.0, $normalized['insurance']['amount']);
        self::assertIsArray($normalized['cod']);
        self::assertSame(12.5, $normalized['cod']['amount']);
    }

    public function testParcelInputRequiresXor(): void
    {
        $this->expectException(InvalidRequestException::class);
        new ParcelInput(
            template: ParcelTemplate::fromString('small'),
            dimensions: new DimensionsInput('80', '360', '640'),
            weight: new WeightInput('1'),
        );
    }
}
