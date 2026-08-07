<?php

declare(strict_types=1);

/**
 * Example: download a shipment label (binary).
 *
 * Env:
 *   SHIPX_TOKEN         (required)
 *   SHIPX_SHIPMENT_ID   (required — already confirmed)
 *   SHIPX_LABEL_FORMAT  (optional, default pdf)
 *   SHIPX_LABEL_OUT     (optional path to write bytes)
 *
 * The shipment must be confirmed (or later). This SDK does not poll.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Model\Label\LabelFormat;
use DevLancer\ShipX\Request\LabelDownloadOptions;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\ShipmentId;

$token = getenv('SHIPX_TOKEN') ?: '';
$shipmentId = (int) (getenv('SHIPX_SHIPMENT_ID') ?: '0');
$formatWire = getenv('SHIPX_LABEL_FORMAT') ?: 'pdf';
$out = getenv('SHIPX_LABEL_OUT') ?: '';

if ($token === '' || $shipmentId < 1) {
    fwrite(STDERR, "Set SHIPX_TOKEN and SHIPX_SHIPMENT_ID environment variables.\n");
    exit(1);
}

$client = ShipXClient::create(
    StaticTokenProvider::fromString($token),
    Environment::sandbox(),
    60.0,
);

$label = $client->labels()->download(
    ShipmentId::fromInt($shipmentId),
    new LabelDownloadOptions(LabelFormat::fromWire($formatWire)),
)->data;

echo sprintf(
    "Downloaded label bytes=%d contentType=%s kind=%s filename=%s\n",
    strlen($label->content),
    $label->contentType,
    $label->kind->value,
    $label->filename ?? 'null',
);

if ($out !== '') {
    file_put_contents($out, $label->content);
    echo "Wrote {$out}\n";
}
