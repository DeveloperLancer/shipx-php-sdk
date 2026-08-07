<?php

declare(strict_types=1);

/**
 * Example: list MPK dictionary entries.
 *
 * Env:
 *   SHIPX_TOKEN   (required)
 *   SHIPX_ORG_ID  (required)
 *   SHIPX_ENV     (optional: production|sandbox, default sandbox)
 *
 * Shipment CreateShipmentRequest::$mpk uses the MPK **name**, not id.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\OrganizationId;

$token = getenv('SHIPX_TOKEN') ?: '';
$orgId = (int) (getenv('SHIPX_ORG_ID') ?: '0');
$envName = getenv('SHIPX_ENV') ?: 'sandbox';

if ($token === '' || $orgId < 1) {
    fwrite(STDERR, "Set SHIPX_TOKEN and SHIPX_ORG_ID.\n");
    exit(1);
}

$environment = $envName === 'production' ? Environment::production() : Environment::sandbox();
$client = ShipXClient::create(StaticTokenProvider::fromString($token), $environment);

$page = $client->mpks()->list(OrganizationId::fromInt($orgId))->data;
echo sprintf("MPK count=%d page=%d\n", $page->count, $page->page);
foreach ($page->items as $mpk) {
    echo sprintf("  id=%d name=%s\n", $mpk->id->value, $mpk->name);
}
