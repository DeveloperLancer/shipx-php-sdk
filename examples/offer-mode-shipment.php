<?php

declare(strict_types=1);

/**
 * Example: offer-mode shipment (create without service → select → buy).
 *
 * Env:
 *   SHIPX_TOKEN   (required)
 *   SHIPX_ORG_ID  (required)
 *   SHIPX_ENV     (optional: production|sandbox, default sandbox)
 *   SHIPX_OFFER_ID (optional — if set, select+buy after create)
 *
 * After create, wait for offers_prepared via webhook or get().
 * This SDK does not poll. Offers expire after ~5 minutes.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Request\CreateShipmentRequest;
use DevLancer\ShipX\Request\CustomAttributesInput;
use DevLancer\ShipX\Request\ParcelInput;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\OfferId;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\PointName;

$token = getenv('SHIPX_TOKEN') ?: '';
$orgId = (int) (getenv('SHIPX_ORG_ID') ?: '0');
$offerId = (int) (getenv('SHIPX_OFFER_ID') ?: '0');
$envName = getenv('SHIPX_ENV') ?: 'sandbox';

if ($token === '' || $orgId < 1) {
    fwrite(STDERR, "Set SHIPX_TOKEN and SHIPX_ORG_ID.\n");
    exit(1);
}

$environment = $envName === 'production' ? Environment::production() : Environment::sandbox();
$client = ShipXClient::create(StaticTokenProvider::fromString($token), $environment, 60.0);

$shipment = $client->shipments()->create(
    OrganizationId::fromInt($orgId),
    new CreateShipmentRequest(
        parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
        receiver: new PeerInput(
            firstName: 'Jan',
            lastName: 'Kowalski',
            email: 'test@example.com',
            phone: '111222333',
        ),
        customAttributes: new CustomAttributesInput(
            targetPoint: PointName::fromString('KRA012'),
        ),
    ),
)->data;

echo sprintf(
    "created id=%d status=%s offers=%d (no service = offer mode)\n",
    $shipment->id->value,
    $shipment->status->value,
    count($shipment->offers),
);

if ($offerId > 0) {
    $selected = $client->shipments()->selectOffer($shipment->id, OfferId::fromInt($offerId))->data;
    echo sprintf("selected status=%s\n", $selected->status->value);
    $bought = $client->shipments()->buy($shipment->id)->data;
    echo sprintf("buy requested status=%s (confirm via webhook/get)\n", $bought->status->value);
} else {
    echo "Set SHIPX_OFFER_ID after offers_prepared to select+buy in this script.\n";
}
