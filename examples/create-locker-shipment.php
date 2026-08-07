<?php

declare(strict_types=1);

/**
 * Example: create a simplified locker shipment.
 *
 * Env:
 *   SHIPX_TOKEN         (required)
 *   SHIPX_ORG_ID        (required)
 *   SHIPX_TARGET_POINT  (optional, default KRA012)
 *
 * After create, status is often "created" with no tracking number.
 * Your application should poll GET /v1/shipments/{id} or wait for a webhook.
 * This SDK does not poll.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Model\Shipment\SendingMethod;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\CustomAttributesInput;
use DevLancer\ShipX\Request\ParcelInput;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\PointName;

$token = getenv('SHIPX_TOKEN') ?: '';
$orgId = (int) (getenv('SHIPX_ORG_ID') ?: '0');
$targetPoint = getenv('SHIPX_TARGET_POINT') ?: 'KRA012';

if ($token === '' || $orgId < 1) {
    fwrite(STDERR, "Set SHIPX_TOKEN and SHIPX_ORG_ID environment variables.\n");
    exit(1);
}

$client = ShipXClient::create(
    StaticTokenProvider::fromString($token),
    Environment::sandbox(),
    60.0,
);

$shipment = $client->shipments()->create(
    OrganizationId::fromInt($orgId),
    new CreateShipmentRequest(
        service: Service::fromString('inpost_locker_standard'),
        parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
        receiver: new PeerInput(
            firstName: 'Jan',
            lastName: 'Kowalski',
            email: 'test@example.com',
            phone: '111222333',
        ),
        customAttributes: new CustomAttributesInput(
            targetPoint: PointName::fromString($targetPoint),
            sendingMethod: SendingMethod::fromString('dispatch_order'),
        ),
        insurance: Money::fromDecimalString('25.00'),
        reference: 'EXAMPLE-' . date('YmdHis'),
    ),
)->data;

echo sprintf(
    "Created shipment id=%d status=%s tracking=%s\n",
    $shipment->id->value,
    $shipment->status->value,
    $shipment->trackingNumber?->value ?? 'null',
);
echo "Next: poll get(ShipmentId) or wait for webhook until confirmed, then fetch label (phase 07).\n";
