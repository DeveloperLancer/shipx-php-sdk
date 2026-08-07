<?php

declare(strict_types=1);

/**
 * Example: parse a ShipX webhook JSON body (no HTTP server in the SDK).
 *
 * Usage:
 *   php examples/parse-webhook.php
 *   php examples/parse-webhook.php path/to/payload.json
 *   type payload.json | php examples/parse-webhook.php
 *
 * Allowlist source IPs with WebhookIpAllowlist::contains($ip) in your endpoint.
 * There is no HMAC in InPost docs — rely on CIDR 91.216.25.0/24 + your app auth.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DevLancer\ShipX\Exception\InvalidWebhookPayloadException;
use DevLancer\ShipX\Webhook\OffersPreparedPayload;
use DevLancer\ShipX\Webhook\ShipmentConfirmedPayload;
use DevLancer\ShipX\Webhook\ShipmentStatusChangedPayload;
use DevLancer\ShipX\Webhook\UnknownWebhookPayload;
use DevLancer\ShipX\Webhook\WebhookIpAllowlist;
use DevLancer\ShipX\Webhook\WebhookPayloadParser;

$json = null;
if (isset($argv[1]) && is_file($argv[1])) {
    $json = file_get_contents($argv[1]);
} elseif (defined('STDIN') && !stream_isatty(STDIN)) {
    $stdin = stream_get_contents(STDIN);
    if (is_string($stdin) && trim($stdin) !== '') {
        $json = $stdin;
    }
}

if ($json === null || $json === false || trim($json) === '') {
    $json = <<<'JSON'
{
  "event_ts": "2020-03-20 15:08:06 +0100",
  "event": "shipment_confirmed",
  "organization_id": 1,
  "payload": {
    "shipment_id": 49,
    "tracking_number": "602677439331630337653846"
  }
}
JSON;
}

$parser = new WebhookPayloadParser();

try {
    $envelope = $parser->parseJson($json);
} catch (InvalidWebhookPayloadException $exception) {
    fwrite(STDERR, 'Invalid webhook: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

echo sprintf(
    "event=%s org=%d ts=%s ip_helper_cidr=%s\n",
    $envelope->event->value,
    $envelope->organizationId->value,
    $envelope->eventTs->format('Y-m-d H:i:s O'),
    WebhookIpAllowlist::CIDR,
);

$payload = $envelope->payload;
if ($payload instanceof ShipmentConfirmedPayload) {
    echo sprintf(
        "confirmed shipment=%d tracking=%s\n",
        $payload->shipmentId->value,
        $payload->trackingNumber->value,
    );
} elseif ($payload instanceof ShipmentStatusChangedPayload) {
    echo sprintf(
        "status_changed shipment=%d status=%s\n",
        $payload->shipmentId->value,
        $payload->status->value,
    );
} elseif ($payload instanceof OffersPreparedPayload) {
    echo sprintf(
        "offers_prepared shipment=%d offers=%d\n",
        $payload->shipmentId->value,
        count($payload->offers),
    );
} elseif ($payload instanceof UnknownWebhookPayload) {
    echo 'unknown payload keys: ' . implode(', ', array_keys($payload->toArray())) . PHP_EOL;
}
