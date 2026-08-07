<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Stage;

use DevLancer\ShipX\Exception\InvalidActionException;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Model\Shipment\SendingMethod;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\CustomAttributesInput;
use DevLancer\ShipX\Request\ParcelInput;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\PointName;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('stage')]
final class ShipmentWriteStageTest extends StageTestCase
{
    #[Test]
    public function createAndBestEffortCancel(): void
    {
        if (!$this->writesEnabled()) {
            self::markTestSkipped('Set SHIPX_STAGE_WRITES=1 to enable write smoke tests.');
        }

        $orgId = $this->organizationId();
        $client = $this->client(120.0);
        $targetPoint = self::env('SHIPX_TARGET_POINT', 'KRA012');

        $created = $client->shipments()->create(
            $orgId,
            new CreateShipmentRequest(
                service: Service::fromString('inpost_locker_standard'),
                parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
                receiver: new PeerInput(
                    firstName: 'Stage',
                    lastName: 'Test',
                    email: 'stage-test@example.com',
                    phone: '111222333',
                ),
                customAttributes: new CustomAttributesInput(
                    targetPoint: PointName::fromString($targetPoint),
                    sendingMethod: SendingMethod::fromString('parcel_locker'),
                ),
                insurance: Money::fromDecimalString('25.00'),
                reference: 'STAGE-' . date('YmdHis'),
            ),
        );

        self::assertContains($created->statusCode, [200, 201]);
        $shipmentId = $created->data->id;

        try {
            $client->shipments()->cancel($shipmentId);
        } catch (InvalidActionException) {
            // Status may already leave the cancelable set; ignore best-effort cleanup.
        }
    }
}
