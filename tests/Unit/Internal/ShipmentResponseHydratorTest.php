<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Internal;

use DevLancer\ShipX\Internal\ShipmentResponseHydrator;
use JsonException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ShipmentResponseHydratorTest extends TestCase
{
    public function testHydratesCreatedShipment(): void
    {
        $shipment = ShipmentResponseHydrator::shipment(self::load('create_created_response.json'));

        self::assertSame(1001, $shipment->id->value);
        self::assertSame('created', $shipment->status->value);
        self::assertTrue($shipment->status->isKnown());
        self::assertNull($shipment->trackingNumber);
        self::assertSame('inpost_locker_standard', $shipment->service?->value);
        self::assertNotNull($shipment->customAttributes?->targetPoint);
        self::assertSame('KRA012', $shipment->customAttributes->targetPoint->value);
        self::assertCount(1, $shipment->parcels);
        self::assertSame('small', $shipment->parcels[0]->template?->value);
    }

    public function testHydratesConfirmedWithTracking(): void
    {
        $shipment = ShipmentResponseHydrator::shipment(self::load('get_confirmed_response.json'));

        self::assertSame('confirmed', $shipment->status->value);
        self::assertSame('5200000123456', $shipment->trackingNumber?->value);
        self::assertNotNull($shipment->selectedOffer);
        self::assertSame(55, $shipment->selectedOffer->id->value);
        self::assertNull($shipment->selectedOffer->rate);
        self::assertCount(1, $shipment->transactions);
    }

    public function testHydratesList(): void
    {
        $page = ShipmentResponseHydrator::shipmentList(self::load('list.json'));

        self::assertCount(1, $page->items);
        self::assertSame(1, $page->count);
        self::assertSame(1001, $page->items[0]->id->value);
    }

    public function testUnknownStatusIsKept(): void
    {
        $shipment = ShipmentResponseHydrator::shipment([
            'id' => 1,
            'status' => 'brand_new_future_status',
            'parcels' => [],
        ]);

        self::assertFalse($shipment->status->isKnown());
        self::assertSame('brand_new_future_status', $shipment->status->value);
    }

    public function testParcelsObjectIsNormalizedToList(): void
    {
        $shipment = ShipmentResponseHydrator::shipment([
            'id' => 2,
            'status' => 'created',
            'parcels' => ['template' => 'medium'],
        ]);

        self::assertCount(1, $shipment->parcels);
        self::assertSame('medium', $shipment->parcels[0]->template?->value);
    }

    /** @return array<string, mixed> */
    private static function load(string $file): array
    {
        $path = dirname(__DIR__, 2) . '/Fixture/Shipment/' . $file;
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $path);
        }
        try {
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Invalid JSON', 0, $exception);
        }
        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new RuntimeException('Expected object');
        }
        $result = [];
        foreach ($decoded as $key => $value) {
            if (!is_string($key)) {
                throw new RuntimeException('Expected string keys');
            }
            $result[$key] = $value;
        }

        return $result;
    }
}
