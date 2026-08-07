<?php

declare(strict_types=1);

/**
 * Example: create a dispatch order for confirmed shipments.
 *
 * Env:
 *   SHIPX_TOKEN         (required)
 *   SHIPX_ORG_ID        (required)
 *   SHIPX_SHIPMENT_IDS  (required, comma-separated confirmed shipment IDs)
 *   SHIPX_ENV           (optional: production|sandbox, default sandbox)
 *
 * Shipments must already be confirmed. external_id may be null after create —
 * refresh with get() or a webhook. This SDK does not poll.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Model\Common\AddressInput;
use DevLancer\ShipX\Request\CreateDispatchOrderRequest;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;

$token = getenv('SHIPX_TOKEN') ?: '';
$orgId = (int) (getenv('SHIPX_ORG_ID') ?: '0');
$shipmentIdsRaw = getenv('SHIPX_SHIPMENT_IDS') ?: '';
$envName = getenv('SHIPX_ENV') ?: 'sandbox';

if ($token === '' || $orgId < 1 || $shipmentIdsRaw === '') {
    fwrite(STDERR, "Set SHIPX_TOKEN, SHIPX_ORG_ID and SHIPX_SHIPMENT_IDS.\n");
    exit(1);
}

$shipments = [];
foreach (explode(',', $shipmentIdsRaw) as $part) {
    $part = trim($part);
    if ($part === '') {
        continue;
    }
    $shipments[] = ShipmentId::fromInt((int) $part);
}

if ($shipments === []) {
    fwrite(STDERR, "SHIPX_SHIPMENT_IDS must contain at least one id.\n");
    exit(1);
}

$environment = $envName === 'production' ? Environment::production() : Environment::sandbox();
$client = ShipXClient::create(StaticTokenProvider::fromString($token), $environment);

$order = $client->dispatchOrders()->create(
    OrganizationId::fromInt($orgId),
    new CreateDispatchOrderRequest(
        shipments: $shipments,
        address: new AddressInput(
            street: 'Malborska',
            buildingNumber: '130',
            city: 'Krakow',
            postCode: '31-209',
            countryCode: 'PL',
        ),
        name: 'Punkt odbioru',
        phone: '505404202',
    ),
)->data;

echo sprintf(
    "dispatch_order=%d status=%s external_id=%s shipments=%d\n",
    $order->id->value,
    $order->status->value,
    $order->externalId ?? 'null',
    count($order->shipments),
);
