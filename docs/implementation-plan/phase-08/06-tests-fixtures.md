# Faza 08 — Testy, fixtures, docs

## 1. Fixtures

```
tests/Fixture/Tracking/tracking.json
tests/Fixture/Tracking/service_history.json
tests/Fixture/Tracking/uknown_tracking_number.json
tests/Fixture/Tracking/not_found.json          # lub reuse Error/resource_not_found.json
tests/Fixture/Status/statuses_en.json          # root array
tests/Fixture/Service/services.json            # root array + nested additional_services
```

`tracking.json` — wzorzec z kb (details z `origin_status`, null `agency`, `expected_flow: []`).

`uknown_tracking_number.json`:

```json
{
  "status": 400,
  "error": "uknown_tracking_number",
  "description": "…",
  "details": null
}
```

## 2. Unit tests (minimum)

| # | Case | Assert |
|---|---|---|
| 2.1 | Tracking get | hydracja details + status; URI encoded |
| 2.2 | Public executor | **brak** `Authorization` (`create` i `createPublic`) |
| 2.3 | Authed mixed | org **ma** Bearer; tracking **nie** |
| 2.4 | `createPublic` | `shipments()` / `labels()` → `ConfigurationException` |
| 2.5 | `uknown_tracking_number` | `BadRequestException` + operationId |
| 2.6 | `resource_not_found` | `NotFoundException` |
| 2.7 | Statuses list | length; query `lang=en_GB` |
| 2.8 | Services | nested `additional_services` |
| 2.9 | Empty `expected_flow` / null agency | OK |
| 2.10 | Unknown status string | `ShipmentStatus::isKnown()===false` |
| 2.11 | Service history | hydracja bez crasha |

Bez Stage; bez asercji że sandbox „działa”.

Pliki:

- `tests/Unit/ShipXClientPublicTest.php`  
- `tests/Unit/Resource/TrackingResourceTest.php`  
- `tests/Unit/Resource/StatusesResourceTest.php`  
- `tests/Unit/Resource/ServicesResourceTest.php`  
- hydrator tests opcjonalnie jeśli logika bogata  

## 3. README

Status: **Phase 08 — Tracking / Statuses / Services (public)**.

```php
$public = ShipXClient::createPublic(Environment::production());
$tracking = $public->tracking()->get(TrackingNumber::fromString('…'))->data;
```

- Ostrzeżenie: **sandbox tracking nie działa**  
- Retencja ~45 dni  
- Różnica: `organization.services` vs `GET /v1/services` vs shipment `additional_services`  
- Authed client: `create(...)` nadal używa public executor dla tracking (bez wycieku Bearer)  

## 4. `examples/track-shipment.php`

Env: `SHIPX_TRACKING_NUMBER` (required) — **bez** tokena.  
Opcjonalnie `SHIPX_ENV=production|sandbox` (default production; sandbox ostrzeżenie na STDERR).
