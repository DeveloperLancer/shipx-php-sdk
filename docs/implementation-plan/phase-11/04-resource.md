# Faza 11 — Resources

## 1. `ShipmentsResource` (rozszerzenie)

```php
/** @return ApiResponse<Shipment> */
public function update(ShipmentId $id, UpdateShipmentRequest $request): ApiResponse;

/** @return ApiResponse<null> */
public function cancel(ShipmentId $id): ApiResponse; // DELETE; 204

/** @return ApiResponse<Shipment> */
public function selectOffer(ShipmentId $id, OfferId $offerId): ApiResponse;

/** @return ApiResponse<Shipment> */
public function buy(ShipmentId $id): ApiResponse;

/** @return ApiResponse<list<Shipment>|…> */ // kształt D260
public function selectOffers(OrganizationId $orgId, SelectOffersBulkRequest $request): ApiResponse;

/** @return ApiResponse<list<Shipment>|…> */ // kształt D261
public function bulkBuy(OrganizationId $orgId, BulkBuyShipmentsRequest $request): ApiResponse;
```

### 1.1. Paths

| Method | Path |
|---|---|
| update | `PUT /v1/shipments/{id}` + `executeDto` |
| cancel | `DELETE /v1/shipments/{id}` → decode null |
| selectOffer | `POST /v1/shipments/{id}/select_offer` |
| buy | `POST /v1/shipments/{id}/buy` |
| selectOffers | `POST /v1/organizations/{org}/shipments/select_offers` |
| bulkBuy | `POST /v1/organizations/{org}/shipments/bulk_buy` |

PHPDoc: async; no poll; oferty 5 min; cancel tylko early statuses (API enforces).

`create()` PHPDoc zaktualizować o offer mode (D252).

---

## 2. `BatchesResource` (nowy)

```php
final class BatchesResource
{
    /** @return ApiResponse<Batch> */
    public function create(OrganizationId $organizationId, CreateBatchRequest $request): ApiResponse;

    /** @return ApiResponse<Batch> */
    public function get(BatchId $batchId): ApiResponse;
}
```

```php
// ShipXClient
public function batches(): BatchesResource
{
    return new BatchesResource($this->requireAuthedExecutor());
}
```

Hydrator: `BatchResponseHydrator` (`@internal`).

---

## 3. `DispatchOrdersResource` — printouts

```php
/** @return ApiResponse</* Binary typ z 07 */> */
public function downloadPrintout(DispatchOrderId $id, ?DispatchOrderPrintoutOptions $options = null): ApiResponse;

/** @return ApiResponse</* Binary */> */
public function downloadPrintouts(
    OrganizationId $organizationId,
    array $dispatchOrderIds, // list<DispatchOrderId>
    ?DispatchOrderPrintoutOptions $options = null,
): ApiResponse;
```

Reuse `BinaryResponseDecoder` + wzorzec z `LabelsResource` (Content-Type, filename z Content-Disposition jeśli już jest).

Query bulk: `dispatch_order_ids[]=` via `QueryString` (jak `shipment_ids[]` w labels). Max 100 lokalnie.

---

## 4. Exception mapping (uzupełnienia)

| error | Exception |
|---|---|
| `invalid_action` | `InvalidActionException` (już) |
| `offer_expired` | `BadRequestException` + exact key (**D255**) |
| `invalid_target_point_for_end_of_week_collection` | BadRequest (400) |
| `invalid_target_point_247_for_end_of_week_collection` | BadRequest |
| 204 cancel | null data |

Opcjonalnie: dodaj `offer_expired` do jawnego match w `ApiExceptionFactory` (jak `uknown_tracking_number`).

---

## 5. List filters (D274)

Jeśli czas: dopisz 1–2 brakujące filtry do `ShipmentListOptions` z searching docs. **Nie** blokuj DoD.
