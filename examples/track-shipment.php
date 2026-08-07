<?php

declare(strict_types=1);

/**
 * Example: public tracking (no Bearer token).
 *
 * Env:
 *   SHIPX_TRACKING_NUMBER (required)
 *   SHIPX_ENV             (optional: production|sandbox, default production)
 *
 * Sandbox tracking is unreliable — prefer production.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\TrackingNumber;

$trackingNumber = getenv('SHIPX_TRACKING_NUMBER') ?: '';
$envName = getenv('SHIPX_ENV') ?: 'production';

if ($trackingNumber === '') {
    fwrite(STDERR, "Set SHIPX_TRACKING_NUMBER environment variable.\n");
    exit(1);
}

$environment = $envName === 'sandbox' ? Environment::sandbox() : Environment::production();
if ($envName === 'sandbox') {
    fwrite(STDERR, "Warning: sandbox tracking is unreliable/empty.\n");
}

$client = ShipXClient::createPublic($environment, 60.0);
$tracking = $client->tracking()->get(TrackingNumber::fromString($trackingNumber))->data;

echo sprintf(
    "tracking=%s status=%s service=%s details=%d\n",
    $tracking->trackingNumber->value,
    $tracking->status?->value ?? 'null',
    $tracking->service?->value ?? 'null',
    count($tracking->trackingDetails),
);
