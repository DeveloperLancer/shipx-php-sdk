# Faza 09 — Testy, fixtures, docs

## 1. Fixtures

```
tests/Fixture/Point/list.json              # items + total_pages
tests/Fixture/Point/point_kra02app.json    # rich single point
# 404 → reuse Error/resource_not_found.json
```

`list.json` musi mieć `total_pages` (Points-specific).

## 2. Unit tests (minimum)

| # | Case | Assert |
|---|---|---|
| 2.1 | get | path encoded name; **Bearer** present |
| 2.2 | list | `PageResult` + `totalPages` |
| 2.3 | Query bool/type | `type=parcel_locker`, `payment_available=true`, `location_247=true` |
| 2.4 | Geo sort | `relative_point=52.123,19.321` + `max_distance` + `sort_by=distance_to_relative_point` |
| 2.5 | Multi name | comma (`name=a,b`) — **nie** `name[]` |
| 2.6 | fields | `fields=a,b` |
| 2.7 | Limits | `per_page=501` / `max_distance=50001` → InvalidRequest, 0 HTTP |
| 2.8 | 404 | NotFound |
| 2.9 | createPublic | `points()` → ConfigurationException |
| 2.10 | Unknown JSON key | hydrator nie pada |

Pliki:

- `tests/Unit/Resource/PointsResourceTest.php`  
- `tests/Unit/Request/PointListOptionsTest.php`  
- `tests/Unit/Internal/PointResponseHydratorTest.php` (opcjonalnie jeśli bogate)  

Bez Stage w DoD.

## 3. README

Status: **Phase 09 — Points**.

| Cel | Example options |
|---|---|
| Paczkomaty odbioru | `type: parcel_locker` |
| COD w punkcie | `paymentAvailable: true` |
| Weekend | `location247: true` |
| Nadanie | `functions: parcel_send` |

- Geowidget V5 = UI poza SDK  
- Duży dataset → cache w aplikacji; `updatedFrom` do sync  
- `target_point` / `dropoff_point` w shipment = `Point.name` (`PointName`)  

## 4. `examples/list-points.php`

Env: `SHIPX_TOKEN` (required), opcjonalnie `SHIPX_CITY`.  
Wypisz kilka `name` / `display_name` / `payment_available`.
