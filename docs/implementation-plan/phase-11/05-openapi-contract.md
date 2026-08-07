# Faza 11 — OpenAPI + contract

## 1. Paths (10) — Bearer

```yaml
/v1/shipments/{shipment_id}:
  put:  updateShipmentV1
  delete: deleteShipmentV1   # 204

/v1/shipments/{shipment_id}/select_offer:
  post: selectShipmentOfferV1

/v1/shipments/{shipment_id}/buy:
  post: buyShipmentV1

/v1/organizations/{organization_id}/shipments/select_offers:
  post: selectOrganizationShipmentOffersV1

/v1/organizations/{organization_id}/shipments/bulk_buy:
  post: bulkBuyOrganizationShipmentsV1

/v1/organizations/{organization_id}/batches:
  post: createOrganizationBatchV1

/v1/batches/{batch_id}:
  get: getBatchByIdV1

/v1/dispatch_orders/{dispatch_order_id}/printout:
  get: getDispatchOrderPrintoutV1   # binary

/v1/organizations/{organization_id}/dispatch_orders/printouts:
  get: getOrganizationDispatchOrderPrintoutsV1  # binary
```

Descriptions:

- Offer flow: create (no service) → `offers_prepared` (webhook/get) → select → buy  
- Oferty ~5 min; pusty update regeneruje  
- Cancel: `created` / `offers_prepared` only  
- Buy/select/batch async — no SDK poll  
- Printouts: PDF/ZIP; max 100  

Zaktualizuj opis `createOrganizationShipmentV1`: service optional (offer mode).

Parameter: `BatchIdPath`.

## 2. Schemas

- `UpdateShipmentRequest`  
- `SelectOfferRequest`  
- `SelectOffersBulkRequest` / selection item  
- `BulkBuyShipmentsRequest`  
- `CreateBatchRequest`  
- `Batch`  
- Binary responses: reuse `LabelBinary` **lub** alias `PrintoutBinary` → ten sam content  

Schemy tylko pod `components.schemas`.

## 3. Coverage

`implementedCount: 32`:

| operationId | publicMethod |
|---|---|
| `updateShipmentV1` | `ShipmentsResource::update()` |
| `deleteShipmentV1` | `ShipmentsResource::cancel()` |
| `selectShipmentOfferV1` | `ShipmentsResource::selectOffer()` |
| `buyShipmentV1` | `ShipmentsResource::buy()` |
| `selectOrganizationShipmentOffersV1` | `ShipmentsResource::selectOffers()` |
| `bulkBuyOrganizationShipmentsV1` | `ShipmentsResource::bulkBuy()` |
| `createOrganizationBatchV1` | `BatchesResource::create()` |
| `getBatchByIdV1` | `BatchesResource::get()` |
| `getDispatchOrderPrintoutV1` | `DispatchOrdersResource::downloadPrintout()` |
| `getOrganizationDispatchOrderPrintoutsV1` | `DispatchOrdersResource::downloadPrintouts()` |

`sdkStatus: implemented` × 10.

## 4. Lock + formal-decisions

```bash
php tools/contract/hash-openapi.php
# implementedCount: 32
```

Dopisz:

- **FORMAL-025**: SDK does not poll for offers_prepared, buy confirmation, or batch child shipments.  
- **FORMAL-026**: Shipment cancel uses DELETE and returns ApiResponse with data=null on HTTP 204; public method is cancel().  
- **FORMAL-027**: Preserve upstream error key offer_expired (map to BadRequestException).  
- **FORMAL-028**: Dispatch-order printouts are binary downloads via BinaryResponseDecoder (same family as labels).  

## 5. ContractArtifactsTest

- count **22 → 32**  
- formal **1..24 → 1..28**  
