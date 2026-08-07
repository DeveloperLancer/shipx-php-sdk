# Faza 08 — Manifest i Definition of Done

## 1. Manifest plików (utworzyć / zaktualizować)

```
src/ShipXClient.php                                 # dual executor, createPublic, guards
src/Serialization/ApiExceptionFactory.php           # uknown_tracking_number

src/Model/Tracking/Tracking.php
src/Model/Tracking/TrackingDetail.php
src/Model/Tracking/TrackingCustomAttributes.php
src/Model/Tracking/MachineDetail.php
src/Model/Tracking/TrackingServiceHistory.php
src/Model/Status/StatusDefinition.php
src/Model/ServiceCatalog/ServiceDefinition.php
src/Model/ServiceCatalog/AdditionalServiceDefinition.php
src/Request/StatusListOptions.php

src/Internal/TrackingResponseHydrator.php
src/Internal/StatusResponseHydrator.php
src/Internal/ServiceCatalogHydrator.php
src/Resource/TrackingResource.php
src/Resource/StatusesResource.php
src/Resource/ServicesResource.php

tests/Unit/ShipXClientPublicTest.php
tests/Unit/Resource/TrackingResourceTest.php
tests/Unit/Resource/StatusesResourceTest.php
tests/Unit/Resource/ServicesResourceTest.php
tests/Fixture/Tracking/tracking.json
tests/Fixture/Tracking/service_history.json
tests/Fixture/Tracking/uknown_tracking_number.json
tests/Fixture/Status/statuses_en.json
tests/Fixture/Service/services.json
tests/Contract/ContractArtifactsTest.php            # count 13; FORMAL 1..18

openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/formal-decisions.json
resources/contract/contract-lock.json
README.md
examples/track-shipment.php
docs/knowledge-base/12-sdk-design-notes.md          # createPublic / publicExecutor
```

## 2. Czego świadomie NIE robić

1. Poll loop / `waitUntilStatus`  
2. Cache statuses/services  
3. Webhooks (faza 12)  
4. Pełna mapa `origin_status` ↔ name w kodzie  
5. Wysyłanie Bearer na public ops  
6. Wymaganie tokena do trackingu  
7. Points (09)  
8. Zmiana `operationsCount` (nadal 37)  
9. Stage live sandbox tracking asserts  
10. Refaktor Labels/Shipments poza Client wiring  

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

- [ ] tracking get + serviceHistory  
- [ ] statuses list + services list  
- [ ] `createPublic` + dual executor; public ops **bez** Authorization  
- [ ] authed client: Bearer na org, **brak** Bearer na tracking  
- [ ] OpenAPI 4 paths `security: []`  
- [ ] coverage `implementedCount=13`; 4× `sdkStatus=implemented`  
- [ ] FORMAL-015…018; lock sha; `operationsCount=37`  
- [ ] README sandbox warning + example bez tokena  
- [ ] Brak poll/cache/webhooks  

## 4. Kryteria odbioru (review)

1. Czy aplikacja tylko-do-trackingu działa bez Parcel Manager token?  
2. Czy pełny client nie wycieka Bearer na `/v1/tracking`?  
3. Czy faza 09 Points zostaje przy Bearer (osobny temat)?  
4. Czy `uknown_tracking_number` (literówka) jest pokryte testem?  

## 5. Handoff → faza 09

- Public pattern gotowy  
- Coverage 13/37  
- Points: Bearer + filters + `total_pages`  

→ [phase-09-points.md](../phase-09-points.md)

## Szacunek

~**2 dni** end-to-end (client refactor jest najdroższy).
