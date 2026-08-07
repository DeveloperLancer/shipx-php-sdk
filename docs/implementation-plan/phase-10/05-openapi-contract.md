# Faza 10 — OpenAPI + contract

## 1. Paths (7) — Bearer (global; **nie** `security: []`)

```yaml
/v1/organizations/{organization_id}/dispatch_orders:
  post:
    operationId: createOrganizationDispatchOrderV1
    # body: CreateDispatchOrderRequest
    # 201/200 → DispatchOrder
  get:
    operationId: getOrganizationDispatchOrdersV1
    parameters: [Page, PerPage, status, tracking_number]
    # 200 → DispatchOrderListResponse

/v1/dispatch_orders/{dispatch_order_id}:
  get:
    operationId: getDispatchOrderByIdV1
  delete:
    operationId: deleteDispatchOrderV1
    # 204 empty

/v1/organizations/{organization_id}/dispatch_orders/{dispatch_order_id}/comment:
  post:
    operationId: createDispatchOrderCommentV1
  put:
    operationId: updateDispatchOrderCommentV1
  delete:
    operationId: deleteDispatchOrderCommentV1
    # 204 empty
```

Parameter: `DispatchOrderIdPath` (`dispatch_order_id`, integer ≥ 1).

Descriptions (OAS + README):

- Przesyłki `confirmed`, jedna kategoria carrier  
- Async `external_id`  
- Debit: `price` często null  
- Typo error key `various_types_of_carrie`  
- Printouts **nie** w tej fazie  

## 2. Schemas (`components.schemas` only)

- `DispatchOrderStatus` (string enum hint + free string OK)  
- `DispatchOrder`  
- `DispatchOrderComment`  
- `DispatchOrderShipmentRef`  
- `CreateDispatchOrderRequest`  
- `DispatchOrderCommentRequest` (`{ comment: string }`)  
- `DispatchOrderListResponse` (paginated; `total_pages` nullable jak inne listy)  

## 3. Coverage

`implementedCount: 22`:

| operationId | publicMethod |
|---|---|
| `createOrganizationDispatchOrderV1` | `DispatchOrdersResource::create()` |
| `getOrganizationDispatchOrdersV1` | `DispatchOrdersResource::list()` |
| `getDispatchOrderByIdV1` | `DispatchOrdersResource::get()` |
| `deleteDispatchOrderV1` | `DispatchOrdersResource::delete()` |
| `createDispatchOrderCommentV1` | `DispatchOrdersResource::addComment()` |
| `updateDispatchOrderCommentV1` | `DispatchOrdersResource::updateComment()` |
| `deleteDispatchOrderCommentV1` | `DispatchOrdersResource::deleteComment()` |

`sdkStatus: implemented` dla tych 7.  
Printout ops zostają `planned` (faza 11).

## 4. Lock + formal-decisions

```bash
php tools/contract/hash-openapi.php
# implementedCount: 22
```

Dopisz:

- **FORMAL-022**: DELETE (DO / comment) maps HTTP 204 to `ApiResponse` with `data=null`; no void returns.  
- **FORMAL-023**: Preserve upstream ShipX error key spelling `various_types_of_carrie`.  
- **FORMAL-024**: SDK does not poll for dispatch-order `external_id` and does not auto-create dispatch orders after shipment create.  

## 5. ContractArtifactsTest

- count **15 → 22**  
- formal **1..21 → 1..24**  
