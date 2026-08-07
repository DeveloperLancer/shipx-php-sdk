# Faza 11 — Overview

## Cel

Domknąć operacje **next** (+ printouts DO oznaczone `later` ale przypisane do fazy 11 w inwentarzu):

- Shipment: **update**, **cancel (DELETE)**, **select_offer**, **buy**, bulk select/buy  
- **Batches**: create + get  
- **Dispatch Order printouts** (binary)  
- Offer-mode create na istniejącym path (bez `service`) — bez pollingu  

| Method | Path | operationId | Public method |
|---|---|---|---|
| `PUT` | `/v1/shipments/{shipment_id}` | `updateShipmentV1` | `ShipmentsResource::update()` |
| `DELETE` | `/v1/shipments/{shipment_id}` | `deleteShipmentV1` | `ShipmentsResource::cancel()` |
| `POST` | `/v1/shipments/{shipment_id}/select_offer` | `selectShipmentOfferV1` | `ShipmentsResource::selectOffer()` |
| `POST` | `/v1/shipments/{shipment_id}/buy` | `buyShipmentV1` | `ShipmentsResource::buy()` |
| `POST` | `.../shipments/select_offers` | `selectOrganizationShipmentOffersV1` | `ShipmentsResource::selectOffers()` |
| `POST` | `.../shipments/bulk_buy` | `bulkBuyOrganizationShipmentsV1` | `ShipmentsResource::bulkBuy()` |
| `POST` | `/v1/organizations/{organization_id}/batches` | `createOrganizationBatchV1` | `BatchesResource::create()` |
| `GET` | `/v1/batches/{batch_id}` | `getBatchByIdV1` | `BatchesResource::get()` |
| `GET` | `/v1/dispatch_orders/{id}/printout` | `getDispatchOrderPrintoutV1` | `DispatchOrdersResource::downloadPrintout()` |
| `GET` | `.../dispatch_orders/printouts` | `getOrganizationDispatchOrderPrintoutsV1` | `DispatchOrdersResource::downloadPrintouts()` |

Coverage po fazie: **32/37** (22 + 10). Pozostałe 5 = MPK + COD report → faza 13.

## Stan wejściowy (po fazie 10)

| Element | Stan | Uwaga dla 11 |
|---|---|---|
| `ShipmentsResource` create/get/list | Gotowe | Rozszerzyć o update/cancel/select/buy/bulk |
| `CreateShipmentRequest` + `service` required | Gotowe | **D252**: `?Service` — null = offer mode |
| `Offer` / `OfferStatus` / `OfferId` / `Transaction` | Gotowe (hydrator 06) | Użyć w select/buy response |
| `BinaryResponseDecoder` + Labels | Gotowe | Printouts DO jak labels |
| `JsonResponseDecoder` 204 → null | Gotowe | cancel DELETE |
| `InvalidActionException` | Gotowe | cancel poza dozwolonym statusem |
| `BatchId` VO | Gotowe (faza 04) | BatchesResource |
| `DispatchOrdersResource` | Gotowe | + printout methods |
| Coverage 22/37 | Gotowe | +10 → lock `implementedCount=32` |

**Nie zaczynać 11**, dopóki: `composer quality` + `composer phpstan:max` zielone (po fazie 10).

## Kolejność wykonania (obowiązkowa)

1. Offer-mode create + request DTOs (update / select / buy / bulk / batch) — [02-models](02-models.md), [03-request](03-request.md)  
2. `ShipmentsResource` metody advanced — [04-resource](04-resource.md)  
3. `BatchesResource` + Client — [04-resource](04-resource.md)  
4. DO printouts (binary) — [04-resource](04-resource.md)  
5. Fixtures + Unit — [06-tests-fixtures](06-tests-fixtures.md)  
6. OpenAPI + coverage/lock/formal — [05-openapi-contract](05-openapi-contract.md)  
7. README + examples — [06-tests-fixtures](06-tests-fixtures.md)  
8. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- Cancel / update / offer select+buy (+ bulk)  
- Batches create/get  
- DO printouts binary  
- Offer-mode create (nullable service)  
- OAS 10 paths  
- Coverage 32/37  
- README: simplified vs offer; async offers/buy  
- Quality + phpstan:max zielone  

## Handoff → faza 12 / 13

- Wszystkie ops `next` (+ DO printouts) zaimplementowane  
- Faza **12** (webhooks/docs/stage) **nie** wymaga 11 do parsera; wymaga 11 przed tagiem **MVP+**  
- Faza **13**: MPK + COD report (5 ops → 37/37) — plan [`phase-13/`](../phase-13/)  

→ [phase-12-webhooks-hardening.md](../phase-12-webhooks-hardening.md) → [`phase-12/`](../phase-12/)  
→ [phase-13-mpk-cod-report.md](../phase-13-mpk-cod-report.md) → [`phase-13/`](../phase-13/)

## Szacunek

- Shipments advanced (cancel/update/offer/buy/bulk): **1,5–2 dni**  
- Batches + printouts + OAS/docs: **+1–1,5 dnia**  
- Łącznie: **~3 dni**  

Nie wciągać webhook servera, pollingu ani MPK.
