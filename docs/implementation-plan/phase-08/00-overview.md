# Faza 08 — Overview

## Cel

Publiczne zasoby API (`security: []`, **bez** wymaganego Bearer) do UI trackingu i słowników:

| Method | Path | operationId | Public method |
|---|---|---|---|
| `GET` | `/v1/tracking/{tracking_number}` | `getTrackingByNumberV1` | `TrackingResource::get()` |
| `GET` | `/v1/tracking/{tracking_number}/service_history` | `getTrackingServiceHistoryV1` | `TrackingResource::serviceHistory()` |
| `GET` | `/v1/statuses` | `getStatusesV1` | `StatusesResource::list()` |
| `GET` | `/v1/services` | `getServicesV1` | `ServicesResource::list()` |

- **Bez** poll loop / cache / webhooków  
- Authed client nadal działa; public ops **nigdy** nie wysyłają `Authorization`  
- Nowy entry: `ShipXClient::createPublic()` dla aplikacji tylko-do-trackingu  

Coverage po fazie: **13/37** (9 + 4).

## Stan wejściowy (po fazie 07)

| Element | Stan | Uwaga dla 08 |
|---|---|---|
| `RequestExecutor(?TokenProvider)` | Gotowe (D24) | `null` = brak Bearer |
| `ShipXClient::create(token…)` | Wymaga tokena (D23) | Rozszerzyć: dual executor + `createPublic` |
| `TrackingNumber`, `PointName`, `DateTimeParser` | Gotowe | |
| `ShipmentStatus`, `Service` ExtensibleEnum | Gotowe (06) | Reuse — **bez** drugiego enum statusów |
| `JsonResponseDecoder::decodeList` | Gotowe | Statuses + Services = root JSON array |
| `ApiExceptionFactory` | Gotowe | Dodać jawny map `uknown_tracking_number` → BadRequest |
| Coverage 9/37 | Gotowe | +4; lock `implementedCount=13` |
| Labels binary path | Gotowe | Nie ruszać w 08 |

**Nie zaczynać 08**, dopóki: `composer quality` + `composer phpstan:max` zielone.

## Kolejność wykonania (obowiązkowa)

1. Refaktor Client (dual executor + `createPublic` + guards) — [02-client](02-client.md)  
2. Modele Tracking / Status / Service catalog — [03-models](03-models.md)  
3. Hydratory + 3 Resource’y — [04-resource](04-resource.md)  
4. Fixtures + Unit (brak Bearer; decodeList; errors) — [06-tests-fixtures](06-tests-fixtures.md)  
5. OpenAPI `security: []` + coverage/lock/formal — [05-openapi-contract](05-openapi-contract.md)  
6. README + `examples/track-shipment.php` — [06-tests-fixtures](06-tests-fixtures.md)  
7. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- `tracking()` / `statuses()` / `services()` na Client  
- `createPublic()` bez tokena  
- OAS 4 paths public  
- Coverage 13/37  
- README: ostrzeżenie sandbox tracking + retencja ~45 dni  
- Quality + phpstan:max zielone  

## Handoff → faza 09

- Public pattern ustalony (`publicExecutor`)  
- Points: **Bearer wymagany** (nie mylić z public tracking)  
- Coverage po Points → 15/37  

→ [phase-09-points.md](../phase-09-points.md)

## Szacunek

- Client refactor + 3 resources + modele: **1–1,5 dnia**  
- + OAS/coverage/docs: **~2 dni** łącznie  
