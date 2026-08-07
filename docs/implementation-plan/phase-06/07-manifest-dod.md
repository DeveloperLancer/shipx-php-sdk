# Faza 06 — Manifest i Definition of Done

## 1. Manifest plików (utworzyć / zaktualizować)

```
src/Model/Service.php
src/Model/Shipment/ShipmentStatus.php
src/Model/Shipment/SendingMethod.php
src/Model/Shipment/ParcelTemplate.php
src/Model/Shipment/OfferStatus.php
src/Model/Shipment/TransactionStatus.php
src/Model/Shipment/Shipment.php
src/Model/Shipment/Parcel.php
src/Model/Shipment/Offer.php
src/Model/Shipment/Transaction.php
src/Model/Shipment/CustomAttributes.php
src/Model/Shipment/Dimensions.php
src/Model/Shipment/Weight.php

src/Request/CreateShipmentRequest.php
src/Request/ParcelInput.php
src/Request/CustomAttributesInput.php
src/Request/DimensionsInput.php
src/Request/WeightInput.php
src/Request/ShipmentListOptions.php

src/Internal/ShipmentResponseHydrator.php
src/Resource/ShipmentsResource.php
src/ShipXClient.php                            # + shipments()

tests/Unit/Resource/ShipmentsResourceTest.php
tests/Unit/Internal/ShipmentResponseHydratorTest.php
tests/Unit/Request/CreateShipmentRequestTest.php
tests/Unit/Request/ParcelInputTest.php
tests/Fixture/Shipment/create_created_response.json
tests/Fixture/Shipment/get_confirmed_response.json
tests/Fixture/Shipment/list.json
# + opcjonalne request fixtures

openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/contract-lock.json
README.md
examples/create-locker-shipment.php
```

## 2. Czego świadomie NIE robić

1. `waitUntilConfirmed` / sleep / retry loop  
2. Offer mode create (bez service) + select/buy  
3. Cancel / update shipment  
4. Labels / dispatch orders  
5. Webhook server  
6. Fluent builders  
7. Pełna walidacja InPost (insurance≥COD, phone regex)  
8. Zmiana `operationsCount` (nadal 37)  
9. Auto-rewrite service POP→customer_service_point  
10. Refaktor faz 01–05 poza niezbędnym wiringiem Client / Contract test counts  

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

- [ ] create/get/list + hydracja (created + confirmed fixtures)  
- [ ] Create **nie** robi follow-up GET (test: 1 request)  
- [ ] OpenAPI: 3 paths Shipments + schemas; `$ref` OK  
- [ ] coverage `implementedCount=6`; 3 nowe ops `implemented`  
- [ ] lock sha + `implementedCount=6`; `operationsCount=37`  
- [ ] `ShipXClient::shipments()`  
- [ ] README async disclaimer + example env-based  
- [ ] Brak pollingu / offer buy / cancel  

## 4. Kryteria odbioru (review)

1. Czy faza 07 może wziąć `ShipmentId` z create i iść po label bez zmian modelu `Shipment`?  
2. Czy PHPDoc/README jasno mówią, że tracking po create bywa null?  
3. Czy `contract-check` łapie literówkę operationId w coverage / OAS?  
4. Czy list filters MVP wystarczą do dema; reszta świadomie w 11?  
5. Czy schemas nie wpadły pod `components.headers`?

## 5. Powiązane pliki planu

- [00-overview](00-overview.md)  
- [01-decisions](01-decisions.md)  
- [02-models](02-models.md)  
- [03-request](03-request.md)  
- [04-resource](04-resource.md)  
- [05-openapi-contract](05-openapi-contract.md)  
- [06-tests-fixtures](06-tests-fixtures.md)  
