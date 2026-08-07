# Faza 11 — Testy, fixtures, docs

## 1. Fixtures

```
tests/Fixture/Shipment/update_response.json
tests/Fixture/Shipment/offers_prepared.json          # offers[] available
tests/Fixture/Shipment/select_offer_response.json
tests/Fixture/Shipment/buy_response.json             # transaction success optional
tests/Fixture/Shipment/bulk_select_response.json
tests/Fixture/Shipment/bulk_buy_response.json
tests/Fixture/Batch/create_response.json
tests/Fixture/Batch/get_response.json
tests/Fixture/DispatchOrder/printout.pdf             # minimal binary (lub .bin)
tests/Fixture/Error/offer_expired.json
tests/Fixture/Error/invalid_action.json              # reuse jeśli jest
tests/Fixture/Error/invalid_target_point_for_end_of_week_collection.json
```

## 2. Unit tests (minimum)

| # | Case | Assert |
|---|---|---|
| 2.1 | create offer mode | body **bez** `service`; 1 HTTP |
| 2.2 | update | PUT path; body partial |
| 2.3 | cancel | DELETE; 204; 1 HTTP |
| 2.4 | cancel invalid_action | `InvalidActionException` |
| 2.5 | selectOffer | POST body `offer_id` **int**; hydracja Shipment |
| 2.6 | buy | POST; Shipment |
| 2.7 | offer_expired | exact error key |
| 2.8 | selectOffers / bulkBuy | org path; int IDs |
| 2.9 | batches create/get | paths + hydracja Batch |
| 2.10 | printout single/bulk | binary decoder; Bearer; query `[]=` |
| 2.11 | createPublic | `batches()` throws; shipments advanced nadal require auth |
| 2.12 | weekend error key | BadRequest exact (opcjonalnie jeśli szybkie) |

Pliki:

- `tests/Unit/Resource/ShipmentsResourceAdvancedTest.php` (lub rozszerz istniejący)  
- `tests/Unit/Resource/BatchesResourceTest.php`  
- `tests/Unit/Resource/DispatchOrdersPrintoutTest.php`  
- request serialize tests (offer_id int, create without service)  

Bez Stage; bez poll.

## 3. README

Status: **Phase 11 — Shipments advanced**.

Porównanie:

| | Simplified | Offer mode |
|---|---|---|
| `service` | required | omit / null |
| Flow | create → (async) confirmed | create → offers_prepared → select → buy |
| Polling | app / webhook | app / webhook |

- Oferty ~5 min; `update()` regeneruje  
- `cancel()` tylko early statuses  
- Batches async per shipment  
- Printouts DO binary; max 100  
- Nadal **bez** poll w SDK  

## 4. Examples

- `examples/offer-mode-shipment.php` — create bez service; komentarz: czekaj na webhook/get; select+buy  
- `examples/cancel-shipment.php` — opcjonalnie cienki  
- Printout: fragment w README lub `examples/download-dispatch-printout.php`  

Env: token, org, shipment/offer ids gdzie potrzeba.
