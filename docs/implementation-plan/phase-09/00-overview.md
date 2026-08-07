# Faza 09 — Overview

## Cel

Wyszukiwanie i pobieranie punktów InPost (lista + szczegóły) — dane pod własny checkout / mapę.

- **Nie** Geowidget UI, **nie** cache w SDK, **nie** Google Maps / Leaflet helpers  
- Auth: **Bearer** (authed executor) — **nie** `publicExecutor`  
- Base URI: wyłącznie `Environment` (ShipX host), **nie** `api.inpost.pl`  

| Method | Path | operationId | Public method |
|---|---|---|---|
| `GET` | `/v1/points` | `getPointsV1` | `PointsResource::list()` |
| `GET` | `/v1/points/{point_name}` | `getPointByNameV1` | `PointsResource::get()` |

Coverage po fazie: **15/37** (13 + 2).

## Stan wejściowy (po fazie 08)

| Element | Stan | Uwaga dla 09 |
|---|---|---|
| `ShipXClient` dual executor + `createPublic` | Gotowe | `points()` → `requireAuthedExecutor()` |
| `PointName`, `Page` / `PageResult` (`?totalPages`) | Gotowe | Points wypełnia `total_pages` |
| `Address` (common) | Gotowe | Reuse jeśli kształt pasuje; inaczej `PointAddress` |
| `QueryString` (list `[]=`) | Gotowe | Multi filters Points = **comma-separated** (nie `[]`) — D205 |
| `RequestValidator` | Gotowe | `per_page` ≤500, `max_distance` ≤50000 |
| Coverage 13/37 | Gotowe | +2; lock `implementedCount=15` |

**Nie zaczynać 09**, dopóki: `composer quality` + `composer phpstan:max` zielone.

## Kolejność wykonania (obowiązkowa)

1. Modele `GeoPoint` / `Point` (+ nested minimal) — [02-models](02-models.md)  
2. `PointListOptions::toQuery()` + limity — [03-request](03-request.md)  
3. `PointResponseHydrator` + `PointsResource` + Client — [04-resource](04-resource.md)  
4. Fixtures + Unit — [06-tests-fixtures](06-tests-fixtures.md)  
5. OpenAPI + coverage/lock/formal — [05-openapi-contract](05-openapi-contract.md)  
6. README + `examples/list-points.php` — [06-tests-fixtures](06-tests-fixtures.md)  
7. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- `points()->list/get`  
- Bogate filtry checkout (locker / COD / weekend / send)  
- OAS 2 paths (Bearer)  
- Coverage 15/37  
- README: Geowidget disclaimer + tabela query  
- Quality + phpstan:max zielone  

## Handoff → faza 10

- Points gotowe do wyboru `target_point` / `dropoff_point` (faza 06)  
- Następne: Dispatch Orders (7 ops; printouts w 11)  
- Coverage po DO → **22/37**  

→ [phase-10-dispatch-orders.md](../phase-10-dispatch-orders.md)

## Szacunek

- Options + query tests + Point core hydrator: **1–1,5 dnia**  
- + OAS/coverage/docs: **~2 dni** łącznie  
