# Faza 06 — Testy, fixtures, docs

## 1. Fixtures (`tests/Fixture/Shipment/`)

| Plik | Treść |
|---|---|
| `create_locker_request.json` | Body simplified locker (service + parcels template + target_point + insurance/cod) — do porównań serialize opcjonalnie |
| `create_created_response.json` | Odpowiedź create: `status=created`, `tracking_number=null`, id int |
| `get_confirmed_response.json` | `status=confirmed`, tracking_number ustawiony, parcels/offers/transactions sensowne lub puste |
| `list.json` | Paginated `{ count, page, per_page, items: [...] }` |
| `create_courier_multipack_request.json` | 2× dimensions+weight (opcjonalnie; może być zbudowane w PHP w teście) |
| `validation_failed.json` | Może reuse `tests/Fixture/Error/validation_failed.json` |

Wzór create locker — z [05-shipments.md](../../knowledge-base/05-shipments.md).

## 2. Unit tests (minimum DoD)

| # | Test | Assert |
|---|---|---|
| 2.1 | create locker | URI org path; body ma `service`, `parcels` **array**, `target_point`; response `created` + null tracking |
| 2.2 | create HTTP count | FakeHttpClient: **dokładnie 1** request (brak auto-get) |
| 2.3 | create courier multipack | 2 parcels dimensions+weight w JSON array |
| 2.4 | get confirmed | `TrackingNumber` zhydratowany |
| 2.5 | list | `PageResult` + query `status`/`page` gdy podane |
| 2.6 | list bez Page | brak `page`/`per_page` w URI |
| 2.7 | validation_failed | `ValidationException` + details + operationId create |
| 2.8 | CreateShipmentRequest empty parcels | `InvalidRequestException` |
| 2.9 | CreateShipmentRequest no receiver | `InvalidRequestException` gdy `!isReturn` |
| 2.10 | ParcelInput xor | template+dimensions → fail; żaden → fail |
| 2.11 | Money w body | `cod.amount` / `insurance.amount` jako number |
| 2.12 | Unknown status | ExtensibleEnum `isKnown()===false` |
| 2.13 | get 404 | `NotFoundException`, operationId `getShipmentByIdV1` |

Bez Stage/sandbox live.

## 3. README

Status: **Phase 06 — Shipments (simplified)**.

Snippet:

```php
$shipment = $client->shipments()->create(
    OrganizationId::fromInt((int) $orgId),
    new CreateShipmentRequest(
        service: Service::fromString('inpost_locker_standard'),
        parcels: [new ParcelInput(template: ParcelTemplate::fromString('small'))],
        receiver: new PeerInput(firstName: 'Jan', lastName: 'Kowalski', email: '…', phone: '…'),
        customAttributes: new CustomAttributesInput(
            targetPoint: PointName::fromString('KRA012'),
            sendingMethod: SendingMethod::fromString('dispatch_order'),
        ),
        insurance: Money::fromDecimalString('25.00'),
    ),
)->data;

// $shipment->status often "created"; $shipment->trackingNumber often null
// Application must poll get() or use webhooks — SDK does not poll.
```

Uwagi:
- Etykieta dopiero po `confirmed` (faza 07)  
- Sandbox: dłuższy HTTP timeout  
- `organization.services` mówi, co wolno  

## 4. Example

`examples/create-locker-shipment.php`:

- Env: `SHIPX_TOKEN`, `SHIPX_ORG_ID`, opcjonalnie `SHIPX_TARGET_POINT`  
- `ShipXClient::create` + sandbox  
- create → echo id + status  
- Komentarz: poll GET / webhook  

Bez commitowania sekretów.
