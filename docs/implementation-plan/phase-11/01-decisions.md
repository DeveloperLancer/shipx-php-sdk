# Faza 11 — Decyzje i ryzyka

> Numeracja **D250+** — unika kolizji z D220–D241 (faza 10).  
> Faza 12: decyzje **D280–D299** ([`phase-12/01-decisions.md`](../phase-12/01-decisions.md)).

## Ryzyka

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| `CreateShipmentRequest.service` required blokuje offer mode | Drift API | **D252**: `?Service`; XOR simplified vs offer |
| Poll `offers_prepared` / buy confirmed | Łamie no-poll | **D251**: PHPDoc + README; zero wait |
| Cancel jako `void` | Niespójne z DO delete | **D253**: `ApiResponse` + 204 → `data=null` |
| Nazwa `delete` vs `cancel` | Mylące vs HTTP DELETE | **D254**: public `cancel()`; operationId `deleteShipmentV1` |
| Bulk body kształt niejasny | Złe serialize | **D258–D259**: int IDs + offer_id map; fixture-first |
| Printouts „opcjonalne” vs handoff z 10 | Scope creep / niedomknięcie | **D266**: **in scope** fazy 11 (binary jak labels) |
| Batch async mylone z sync response | Oczekiwanie w SDK | **D264**: create zwraca Batch; statusy per shipment poza SDK |
| `offer_expired` „naprawiany” | Drift keys | **D255**: exact key → `BadRequestException` (jak inne 400) |
| Lokalna walidacja statusów przed cancel | Extra GET | **D256**: nie sprawdzaj lokalnie; API → `invalid_action` |
| `lock.implementedCount` ≠ coverage | Fail gate | Oba = **32** w tym samym kroku |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D250 | Scope | 10 ops z inwentarza phase=11 (8× `next` + 2× printouts `later`) |
| D251 | No poll | Zero wait na `offers_prepared` / `confirmed` / batch children; app = get/webhook |
| D252 | Offer-mode create | Ten sam path + `CreateShipmentRequest` z `?Service $service = null`; `service === null` → offer mode; **wymagany** `service` w simplified (gdy non-null) |
| D253 | Cancel HTTP | `DELETE /v1/shipments/{id}`; 204 → `ApiResponse` `data=null` |
| D254 | Cancel API name | Public method **`cancel()`** (nie `delete()`); mapuje `deleteShipmentV1` |
| D255 | `offer_expired` | Exact key; mapuj jak 400 → `BadRequestException` (opcjonalnie jawny match w factory jak `uknown_tracking_number`) |
| D256 | Cancel statuses | Docs: tylko `created` / `offers_prepared`; **bez** lokalnego gate — `InvalidActionException` z API |
| D257 | Update | `PUT` pełny/partial wg docs; pusty/minimal update może regenerować oferty — udokumentuj; body = `UpdateShipmentRequest` (pola jak create, wszystkie opcjonalne poza regułami docs) |
| D258 | `selectOffer` | Body `{ "offer_id": <int> }`; response → `Shipment` |
| D259 | `buy` | Body puste `{}` lub wg docs; response → `Shipment` (transactions mogą być async) |
| D260 | Bulk select | `POST .../select_offers`; body lista `{ shipment_id, offer_id }` (int); response — lista/collection wg fixture (prefer `list<Shipment>` lub cienki result DTO) |
| D261 | Bulk buy | `POST .../bulk_buy`; body lista `shipment_id` (int[]); response wg fixture |
| D262 | Auth | Wszystko Bearer / `requireAuthedExecutor` |
| D263 | Batches resource | Osobny `BatchesResource`; `ShipXClient::batches()` |
| D264 | Batch model | `Batch` z `BatchId`, status?, href?, nested shipment refs (cienkie); create async — **nie** poll children |
| D265 | Batch create body | Lista shipment payloads **lub** shipment IDs — **ustalić na docs/fixture**; preferencja: tablica create-shipment-like objects **albo** `list<ShipmentId>` jeśli API tak ma; nie zgaduj — fixture-first |
| D266 | Printouts | **In scope**; `BinaryResponseDecoder`; reuse format options jak labels gdzie pasuje; max 100 |
| D267 | Printout single | `GET /v1/dispatch_orders/{id}/printout` → binary `ApiResponse` |
| D268 | Printout bulk | `GET .../dispatch_orders/printouts` + query IDs (`[]=` jak labels); max 100 |
| D269 | Coverage | `implementedCount = 32` (22 + 10) |
| D270 | operationsCount | Nadal **37** |
| D271 | formal-decisions | FORMAL-025…028 (no poll offer/buy; cancel 204; offer_expired key; printouts binary) |
| D272 | Weekend errors | Fixture/map test dla `invalid_target_point_for_end_of_week_collection` (+ `_247_`) — bez nowej logiki create |
| D273 | `only_choice_of_offer` | Już w create (06); select bez buy gdy true — tylko docs |
| D274 | List filters | Tylko brakujące krytyczne z searching docs; **nie** blokuj DoD na pełnym parity filtrów |
| D275 | No auto-buy | Żadnego auto select/buy po create (ani simplified, ani offer) |

## Poza scope (świadomie)

- Polling / `waitUntilOffersPrepared` / sleep  
- Webhook HTTP server (faza 12)  
- MPK CRUD / COD report (faza 13)  
- Allegro-specific OAuth  
- Auto-buy po create  
- Idealna hydracja wszystkich obscure batch fields  
- Zmiana `operationsCount`  
- Retry HTTP / auto X-Request-ID  
