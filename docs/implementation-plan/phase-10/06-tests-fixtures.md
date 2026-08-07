# Faza 10 — Testy, fixtures, docs

## 1. Fixtures

```
tests/Fixture/DispatchOrder/create_response.json       # id, status=new, external_id=null, shipments[]
tests/Fixture/DispatchOrder/get_with_external_id.json  # external_id string, price null/object
tests/Fixture/DispatchOrder/list.json                  # items + page meta
tests/Fixture/DispatchOrder/comment_response.json      # comment object (lub DO z comments)
tests/Fixture/Error/already_dispatched.json            # lub DispatchOrder/
tests/Fixture/Error/various_types_of_carrie.json       # exact key
tests/Fixture/Error/invalid_status.json
# 404 → reuse Error/resource_not_found.json
```

Create fixture: `external_id: null` obowiązkowe (D225).

## 2. Unit tests (minimum)

| # | Case | Assert |
|---|---|---|
| 2.1 | create | URI org path; body `shipments` **int[]**; address nested; 201 → `DispatchOrder` |
| 2.2 | create | `externalId === null` OK; **1** HTTP (brak auto-get) |
| 2.3 | get | `external_id` string hydratuje |
| 2.4 | list | `status=new,sent` + page query |
| 2.5 | delete | 204, `data === null`, headers, **1** HTTP |
| 2.6 | addComment / updateComment | JSON `{comment}`; zwrot `DispatchOrderComment` |
| 2.7 | deleteComment | 204, `data === null` |
| 2.8 | Errors | `already_dispatched`, `various_types_of_carrie` (key exact) |
| 2.9 | Empty shipments / empty name | `InvalidRequestException`, 0 HTTP |
| 2.10 | createPublic | `dispatchOrders()` → `ConfigurationException` |
| 2.11 | Bearer | Authorization na create/list |

Pliki:

- `tests/Unit/Resource/DispatchOrdersResourceTest.php`  
- `tests/Unit/Request/CreateDispatchOrderRequestTest.php` (serialize int[])  
- opcjonalnie hydrator test  

Bez Stage; bez poll `external_id`.

## 3. README

Status: **Phase 10 — Dispatch Orders**.

Flow:

```text
create shipment (sending_method=dispatch_order)
  → app: wait confirmed (poll/webhook)   ← poza SDK
  → dispatchOrders()->create(...)
  → app: optional get() until external_id ← poza SDK
```

- Homogeniczność carrier (locker XOR courier)  
- Printouts → faza 11  
- `createPublic` nie obsługuje DO  

## 4. `examples/create-dispatch-order.php`

Env: `SHIPX_TOKEN`, `SHIPX_ORG_ID`, `SHIPX_SHIPMENT_IDS` (comma, already confirmed).  
Wypisz `id`, `status`, `external_id` (może null).
