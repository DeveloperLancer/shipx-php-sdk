<?php

declare(strict_types=1);

/**
 * Example: list InPost points (Paczkomaty / PaczkoPunkty).
 *
 * Env:
 *   SHIPX_TOKEN  (required)
 *   SHIPX_CITY   (optional city filter)
 *   SHIPX_ENV    (optional: production|sandbox, default sandbox)
 *
 * Geowidget V5 is UI outside this SDK. Prefer app-side caching for large datasets.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\PointListOptions;
use DevLancer\ShipX\ShipXClient;

$token = getenv('SHIPX_TOKEN') ?: '';
$city = getenv('SHIPX_CITY') ?: null;
$envName = getenv('SHIPX_ENV') ?: 'sandbox';

if ($token === '') {
    fwrite(STDERR, "Set SHIPX_TOKEN environment variable.\n");
    exit(1);
}

$environment = $envName === 'production' ? Environment::production() : Environment::sandbox();
$client = ShipXClient::create(StaticTokenProvider::fromString($token), $environment);

$page = $client->points()->list(new PointListOptions(
    page: new Page(1, 10),
    type: 'parcel_locker',
    paymentAvailable: true,
    location247: true,
    city: $city === '' ? null : $city,
))->data;

foreach ($page->items as $point) {
    echo sprintf(
        "%s | %s | payment=%s | 24/7=%s\n",
        $point->name->value,
        $point->displayName ?? '-',
        $point->paymentAvailable === null ? '?' : ($point->paymentAvailable ? 'yes' : 'no'),
        $point->location247 === null ? '?' : ($point->location247 ? 'yes' : 'no'),
    );
}

echo sprintf("count=%d page=%d/%s\n", $page->count, $page->page, $page->totalPages ?? '?');
