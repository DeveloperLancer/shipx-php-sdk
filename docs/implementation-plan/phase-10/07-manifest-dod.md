# Faza 10 — Manifest i Definition of Done

## 1. Manifest plików

```
src/Model/DispatchOrder/DispatchOrderStatus.php
src/Model/DispatchOrder/DispatchOrder.php
src/Model/DispatchOrder/DispatchOrderComment.php
src/Model/DispatchOrder/DispatchOrderShipmentRef.php
src/Request/CreateDispatchOrderRequest.php
src/Request/DispatchOrderCommentRequest.php
src/Request/DispatchOrderListOptions.php
src/Internal/DispatchOrderResponseHydrator.php
src/Resource/DispatchOrdersResource.php
src/ShipXClient.php                                 # + dispatchOrders()

tests/Unit/Resource/DispatchOrdersResourceTest.php
tests/Unit/Request/CreateDispatchOrderRequestTest.php
tests/Fixture/DispatchOrder/create_response.json
tests/Fixture/DispatchOrder/get_with_external_id.json
tests/Fixture/DispatchOrder/list.json
tests/Fixture/DispatchOrder/comment_response.json
tests/Fixture/Error/already_dispatched.json          # lub pod DispatchOrder/
tests/Fixture/Error/various_types_of_carrie.json
tests/Fixture/Error/invalid_status.json
tests/Contract/ContractArtifactsTest.php             # 22; FORMAL 1..24

openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/formal-decisions.json
resources/contract/contract-lock.json
README.md
examples/create-dispatch-order.php
```

## 2. Czego świadomie NIE robić

1. Printouts / manifest PDF  
2. Auto DO po create shipment  
3. `waitUntilExternalId` / sleep / polling  
4. Lokalna walidacja confirmed / carrier mix  
5. „Poprawianie” `various_types_of_carrie`  
6. `void` zamiast `ApiResponse` na DELETE  
7. Zmiana `operationsCount`  
8. Dodawanie printout paths do OAS w tej fazie  
9. Public (no-token) dispatch orders  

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

- [ ] 7 metod Resource + hydracja DO / comment / list  
- [ ] 204 delete/deleteComment → `data=null`  
- [ ] Create body `shipments` jako int[]  
- [ ] OpenAPI 7 paths DO (+ comments); **bez** printouts  
- [ ] coverage `implementedCount=22`; 7× implemented  
- [ ] FORMAL-022…024; lock sha; ops=37  
- [ ] README flow confirmed → DO + async external_id  
- [ ] Brak poll / auto-DO / printouts  

## 4. Kryteria odbioru (review)

1. Czy MVP 05–10 da się zademonstrować end-to-end bez fazy 11?  
2. Czy faza 11 printouts podepnie się pod ten sam Resource bez łamania API?  
3. Czy typo `various_types_of_carrie` przechodzi test (exact key)?  
4. Czy `RequestNormalizer` nie stringifikuje `shipments` (int[] jak labels)?  
5. Czy `PageResult.totalPages` nullable nie psuje list bez `total_pages`?  

## 5. Handoff → faza 11 / 12

- DO CRUD + comments gotowe  
- Coverage 22/37 → po advanced/printouts w 11 rośnie dalej  
- Faza 12 może startować równolegle (webhooks/docs/stage)  

→ [phase-11-shipments-advanced.md](../phase-11-shipments-advanced.md)  
→ [phase-12-webhooks-hardening.md](../phase-12-webhooks-hardening.md)

## Szacunek

~**2 dni** end-to-end.
