# shipx-php-sdk

Independent PHP 8.1+ **library** (not an application) for the InPost **ShipX API**.

This package is **not affiliated** with InPost. Documentation and the OpenAPI spec are community-maintained.

**SemVer:** `0.x` may introduce breaking changes — pin Composer constraints. `1.0.0` will mean stable public DTOs.

## Requirements

- PHP 8.1+
- `ext-json`
- Composer 2

## Install

```bash
composer require dev-lancer/shipx-php-sdk
```

## Quick start

```php
use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\ShipXClient;

$client = ShipXClient::create(
    StaticTokenProvider::fromString(getenv('SHIPX_TOKEN')),
    Environment::sandbox(), // or Environment::production()
    timeout: 60.0, // sandbox create can be slow; default is 30s
);

// Public (no Bearer) resources: tracking / statuses / services
$public = ShipXClient::createPublic(Environment::sandbox());
```

## Async flow

ShipX create is asynchronous. Typical path:

```text
create shipment → (poll GET /v1/shipments/{id}  OR  webhook) → label / next action
```

This SDK **does not poll**. Your application waits via `get()` or webhooks.

| | Simplified | Offer mode |
|---|---|---|
| `service` | set | omit / `null` |
| Flow | create → confirmed | create → `offers_prepared` → `selectOffer` → `buy` |
| Waiting | app poll / webhook | app poll / webhook |

Notes:

- Offers typically last ~5 minutes; a minimal `update()` may regenerate them  
- `cancel()` → HTTP DELETE; API accepts only early statuses (`created` / `offers_prepared`)  
- Batches: children resolve asynchronously — no SDK poll  
- Dispatch-order printouts: max 100 IDs; binary PDF/ZIP  

## Resources (37 / 37 operations)

- **Organizations** — list / get / statistics  
- **Shipments** — create / get / list / update / `cancel()` (HTTP DELETE) / selectOffer / buy / bulk  
- **Batches** — create / get (children async; no SDK poll)  
- **Labels** — single + bulk binary (Pdf / Zpl / Epl / Zip)  
- **Tracking / Statuses / Services** — public executor (`createPublic`)  
- **Points** — list / get (Bearer)  
- **Dispatch Orders** — CRUD + comments + printouts (binary)  
- **MPK** — list / create / get / update (dictionary; shipment `mpk` = **name**)  
- **Reports** — COD binary download (`reports()->cod`)  

## MPK

```php
$mpk = $client->mpks()->create($orgId, new MpkWriteRequest('Marketing', 'Marketing dept'))->data;
// On shipment create/update use the name string:
// new CreateShipmentRequest(..., mpk: $mpk->name)
```

Renaming an MPK does **not** rewrite historical shipment assignments. There is no DELETE endpoint.

## COD report

```php
use DevLancer\ShipX\Model\Report\CodReportFormat;
use DevLancer\ShipX\Request\CodReportOptions;

$report = $client->reports()->cod($orgId, new CodReportOptions(
    new DateTimeImmutable('2024-01-01'),
    new DateTimeImmutable('2024-01-31'),
    CodReportFormat::csv(),
))->data;

file_put_contents('cod.csv', $report->content); // SDK does not parse CSV rows
```

## Webhooks

Library-only parser — **no** HTTP server, middleware, or HMAC (InPost does not document signatures).

```php
use DevLancer\ShipX\Webhook\WebhookIpAllowlist;
use DevLancer\ShipX\Webhook\WebhookPayloadParser;

if (!WebhookIpAllowlist::contains($remoteIp)) {
    // reject
}

$envelope = (new WebhookPayloadParser())->parseJson($rawBody);
```

Known events: `shipment_confirmed`, `shipment_status_changed`, `offers_prepared`. Unknown events → `UnknownWebhookPayload` (no throw).  
Source CIDR: `91.216.25.0/24`. See [`examples/parse-webhook.php`](examples/parse-webhook.php).

## Examples

Examples live in the GitHub repository (Packagist dist may omit `/examples` via `.gitattributes`):

- `examples/create-locker-shipment.php`
- `examples/offer-mode-shipment.php`
- `examples/download-label.php`
- `examples/track-shipment.php`
- `examples/list-points.php`
- `examples/create-dispatch-order.php`
- `examples/parse-webhook.php`
- `examples/list-mpks.php`
- `examples/download-cod-report.php`

## Stage / sandbox smoke

```bash
composer test-stage   # requires SHIPX_TOKEN + SHIPX_ORG_ID; writes need SHIPX_STAGE_WRITES=1
```

Details: [`tools/stage/README.md`](tools/stage/README.md). Not part of `composer quality`.

## OpenAPI / Contract

- Unofficial spec: [`openapi/openapi.yaml`](openapi/openapi.yaml) (OpenAPI **3.0.3**)
- Inventory: [`resources/contract/operations.json`](resources/contract/operations.json) (37 ops; **37** implemented)
- Gate: `composer contract-check` (included in `composer quality`)

After editing the OAS, refresh the lock hash with `php tools/contract/hash-openapi.php`.

Internal notes:

- Knowledge base: [`docs/knowledge-base/`](docs/knowledge-base/README.md)
- Implementation plan: [`docs/implementation-plan/`](docs/implementation-plan/README.md)
- Changelog: [`CHANGELOG.md`](CHANGELOG.md)

PHPStan: floor **level 7** (`composer phpstan`), target **level 9** (`composer phpstan:max`).

## Out of scope

- Polling helpers / queues / cron  
- Webhook **HTTP server** / framework bridges  
- HMAC verification / auto `X-Request-ID` / HTTP Retry  
- Geowidget UI, Google Maps helpers  
- GitHub Actions, InPost Global / IT-only hosts as first-class envs  
- MPK DELETE / COD CSV row ORM  

## Development

```bash
composer install
composer quality
composer test
composer phpstan
composer phpstan:max
composer cs-fix
```

`composer quality` runs validate, contract-check, CS check, PHPStan (level 7), unit tests, and docs-check.

## License

MIT — see [`LICENSE`](LICENSE).
