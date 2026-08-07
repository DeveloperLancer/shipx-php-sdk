# Faza 11 — Manifest i Definition of Done

## 1. Manifest plików

```
src/Request/CreateShipmentRequest.php              # ?Service (D252)
src/Request/UpdateShipmentRequest.php
src/Request/SelectOfferRequest.php
src/Request/SelectOffersBulkRequest.php            # + selection item
src/Request/BulkBuyShipmentsRequest.php
src/Request/CreateBatchRequest.php
src/Request/DispatchOrderPrintoutOptions.php       # opcjonalnie
src/Model/Batch/Batch.php
src/Internal/BatchResponseHydrator.php
src/Resource/ShipmentsResource.php                 # + update/cancel/select/buy/bulk
src/Resource/BatchesResource.php
src/Resource/DispatchOrdersResource.php            # + printouts
src/ShipXClient.php                                # + batches()
src/Serialization/ApiExceptionFactory.php         # opcjonalnie offer_expired match

tests/Unit/Resource/ShipmentsResourceAdvancedTest.php
tests/Unit/Resource/BatchesResourceTest.php
tests/Unit/Resource/DispatchOrdersPrintoutTest.php
tests/Unit/Request/CreateShipmentOfferModeTest.php
tests/Fixture/Shipment/...
tests/Fixture/Batch/...
tests/Fixture/Error/offer_expired.json
tests/Contract/ContractArtifactsTest.php           # 32; FORMAL 1..28

openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/formal-decisions.json
resources/contract/contract-lock.json
README.md
examples/offer-mode-shipment.php
examples/download-dispatch-printout.php            # opcjonalnie
```

## 2. Czego świadomie NIE robić

1. Polling / wait-loop na oferty, buy, batch children  
2. Auto select/buy po create  
3. Webhook server (faza 12)  
4. MPK / COD report (faza 13)  
5. `void` na cancel  
6. Zmiana `operationsCount`  
7. Pełne parity wszystkich list filters (D274)  
8. Idealna hydracja obscure batch fields  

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

- [ ] update + cancel (204) + selectOffer + buy + bulk ×2  
- [ ] offer-mode create (`service` null)  
- [ ] Batches create/get  
- [ ] DO printouts binary (single + bulk)  
- [ ] OpenAPI 10 paths; create description offer mode  
- [ ] coverage `implementedCount=32`; 10× implemented  
- [ ] FORMAL-025…028; lock sha; ops=37  
- [ ] README simplified vs offer; no poll  
- [ ] `offer_expired` exact key w teście  

## 4. Kryteria odbioru (review)

1. Czy `cancel()` vs HTTP DELETE jest jasne w PHPDoc?  
2. Czy create bez `service` nie psuje istniejących testów simplified?  
3. Czy printouts reuse Labels binary path (nie duplikują decoder)?  
4. Czy faza 12 może parsować `offers_prepared` bez zależności od buy?  
5. Czy bulk body jest zgodne z docs (fixture), nie zgadnięte?  

## 5. Handoff → faza 12 / 13

- next + printouts zamknięte; coverage **32/37**  
- 12: webhooks/docs/stage (0 nowych ops)  
- 13: 5 later ops → **37/37**  

→ [phase-12-webhooks-hardening.md](../phase-12-webhooks-hardening.md) → [`phase-12/`](../phase-12/)  
→ [phase-13-mpk-cod-report.md](../phase-13-mpk-cod-report.md)

## Szacunek

~**3 dni** end-to-end.
