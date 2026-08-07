# Faza 10 — Overview

## Cel

Zamawianie odbioru przesyłek przez kuriera: **create / list / get / delete** + **CRUD komentarza** — bez automatycznego DO po create shipment, bez printouts (faza 11), bez poll na `external_id`.

| Method | Path | operationId | Public method |
|---|---|---|---|
| `POST` | `/v1/organizations/{organization_id}/dispatch_orders` | `createOrganizationDispatchOrderV1` | `DispatchOrdersResource::create()` |
| `GET` | `/v1/organizations/{organization_id}/dispatch_orders` | `getOrganizationDispatchOrdersV1` | `DispatchOrdersResource::list()` |
| `GET` | `/v1/dispatch_orders/{dispatch_order_id}` | `getDispatchOrderByIdV1` | `DispatchOrdersResource::get()` |
| `DELETE` | `/v1/dispatch_orders/{dispatch_order_id}` | `deleteDispatchOrderV1` | `DispatchOrdersResource::delete()` |
| `POST` | `.../dispatch_orders/{id}/comment` | `createDispatchOrderCommentV1` | `addComment()` |
| `PUT` | `.../dispatch_orders/{id}/comment` | `updateDispatchOrderCommentV1` | `updateComment()` |
| `DELETE` | `.../dispatch_orders/{id}/comment` | `deleteDispatchOrderCommentV1` | `deleteComment()` |

Printouts (`getDispatchOrderPrintoutV1`, `getOrganizationDispatchOrderPrintoutsV1`) → **faza 11**.

Coverage po fazie: **22/37** (15 + 7).

**MVP klientowy (fazy 05–10)** zamyka się tu pod kątem happy-path ShipX (org → shipment → label → track → points → DO). Fazy 11–12 = advanced + webhooks/hardening.

## Stan wejściowy (po fazie 09)

| Element | Stan | Uwaga dla 10 |
|---|---|---|
| `DispatchOrderId`, `ShipmentId`, `OrganizationId` | Gotowe (faza 04) | Path / body |
| `AddressInput`, `Address`, `Money`, `Page`/`PageResult` | Gotowe | Create + hydracja |
| `TrackingNumber` | Gotowe | List filter + nested ref |
| `RequestNormalizer` + `IntId` → string | Gotowe | Create `shipments` → **jawne int** jak labels (`->value`) — D222 |
| `JsonResponseDecoder` 204 → null | Gotowe | delete / deleteComment |
| `LabelBulkDownloadRequest` wzorzec list ID | Gotowe | Skopiuj serializację int[] |
| Bearer / `requireAuthedExecutor` | Gotowe | `dispatchOrders()` authed |
| Coverage 15/37 | Gotowe | +7 → lock `implementedCount=22` |

**Nie zaczynać 10**, dopóki: `composer quality` + `composer phpstan:max` zielone (po fazie 09).

## Kolejność wykonania (obowiązkowa)

1. Modele status / DO / comment / shipment ref — [02-models](02-models.md)  
2. Request DTO + list options + walidacja — [03-request](03-request.md)  
3. Hydrator + Resource + Client — [04-resource](04-resource.md)  
4. Fixtures + Unit — [06-tests-fixtures](06-tests-fixtures.md)  
5. OpenAPI + coverage/lock/formal — [05-openapi-contract](05-openapi-contract.md)  
6. README + `examples/create-dispatch-order.php` — [06-tests-fixtures](06-tests-fixtures.md)  
7. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- `dispatchOrders()->create/list/get/delete` + comment CRUD  
- 204 → `ApiResponse` z `data=null`  
- OAS 7 paths (bez printouts)  
- Coverage 22/37  
- README: confirmed → DO; async `external_id`  
- Quality + phpstan:max zielone  

## Handoff → faza 11 / 12

- DO CRUD + comments gotowe  
- Printouts DO + shipment advanced → faza 11  
- Coverage po 10 = **22/37**  
- Faza **12** (webhooks/docs/stage) może iść równolegle / po 10 bez czekania na 11  

→ [phase-11-shipments-advanced.md](../phase-11-shipments-advanced.md)  
→ [phase-12-webhooks-hardening.md](../phase-12-webhooks-hardening.md)

## Szacunek

- Resource + comments + 204 + errors: **1–1,5 dnia**  
- + OAS/coverage/docs: **~2 dni** łącznie  

Nie wciągać printouts ani offer mode do tej fazy.
