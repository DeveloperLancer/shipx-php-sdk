# Faza 09 — Manifest i Definition of Done

## 1. Manifest plików

```
src/Model/Point/GeoPoint.php
src/Model/Point/Point.php
src/Model/Point/PointAddress.php              # jeśli nie reuse Address
src/Request/PointListOptions.php
src/Internal/PointResponseHydrator.php
src/Resource/PointsResource.php
src/ShipXClient.php                           # + points()

tests/Unit/Resource/PointsResourceTest.php
tests/Unit/Request/PointListOptionsTest.php
tests/Unit/Internal/PointResponseHydratorTest.php
tests/Fixture/Point/list.json
tests/Fixture/Point/point_kra02app.json
tests/Contract/ContractArtifactsTest.php      # 15; FORMAL 1..21

openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/formal-decisions.json
resources/contract/contract-lock.json
README.md
examples/list-points.php
```

## 2. Czego świadomie NIE robić

1. Geowidget JS/CSS / embed  
2. Google Maps / Leaflet helpers  
3. Cache / Redis / file persist w SDK  
4. Wrappery `parcelLockersInCity()` w `src/`  
5. Host `api.inpost.pl`  
6. Public (no-token) points  
7. Idealna hydracja 100% obscure fields  
8. Zmiana `operationsCount`  
9. Encoding multi filters jako `name[]=` (docs = comma)  

## 3. Definition of Done

```bash
composer validate-project
composer contract-check
composer cs-check
composer phpstan
composer phpstan:max
composer test
composer docs-check
composer quality
```

Checklist:

- [ ] list/get + hydracja Point + `total_pages`  
- [ ] PointListOptions query + limity lokalne  
- [ ] Bearer na points; `createPublic` zablokowany  
- [ ] OpenAPI 2 paths + parameters  
- [ ] coverage `implementedCount=15`; 2× implemented  
- [ ] FORMAL-019…021; lock sha; ops=37  
- [ ] README checkout table + Geowidget disclaimer  
- [ ] Brak Geowidget/cache/Maps  

## 4. Kryteria odbioru (review)

1. Czy `target_point` (faza 06) spina się z `Point.name` / `PointName`?  
2. Czy `PageResult.totalPages` nie psuje org/shipment list (nullable)?  
3. Czy multi filters to comma, nie `[]`?  
4. Czy faza 10 DO nie wymaga zmian Points?  

## 5. Handoff → faza 10

- Points gotowe do checkout  
- Coverage 15/37 → po DO **22/37**  

→ [phase-10-dispatch-orders.md](../phase-10-dispatch-orders.md)

## Szacunek

~**2 dni** end-to-end.
