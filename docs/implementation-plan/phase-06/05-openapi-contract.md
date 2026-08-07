# Faza 06 — OpenAPI i kontrakt

## 1. OpenAPI paths (tag `Shipments`)

### 1.1. `POST /v1/organizations/{organization_id}/shipments`

- operationId: `createOrganizationShipmentV1`  
- parameters: `OrganizationIdPath`  
- body: `CreateShipmentRequest` schema  
- responses: `201` lub `200` (potwierdź przy implementacji z docs; ShipX często 201/200 — zaakceptuj oba w decoderze success 2xx)  
- description (wymagane):

> Asynchronous: response typically has `status=created` and `tracking_number=null`. Applications must poll `GET /v1/shipments/{id}` or use webhooks. This SDK does not poll.

### 1.2. `GET /v1/shipments/{shipment_id}`

- Path param: `ShipmentIdPath` (dodać do `components.parameters` jeśli brak — `shipment_id` int ≥1)  
- operationId: `getShipmentByIdV1`

### 1.3. `GET /v1/organizations/{organization_id}/shipments`

- Page, PerPage, + query params MVP (status, tracking_number, service, reference, id)  
- operationId: `getOrganizationShipmentsV1`  
- response: `ShipmentListResponse` (PaginatedMeta + `items: Shipment[]`)

## 2. Schemas do dodania (`components.schemas`)

- `Service` (string), lub tylko string fields — OK string  
- `Shipment`, `Parcel`, `Offer`, `Transaction`, `CustomAttributes`, `Dimensions`, `Weight`  
- `CreateShipmentRequest`, `ParcelInput`, `DimensionsInput`, `WeightInput`, `CustomAttributesInput`  
- `ShipmentListResponse`  
- Reuse: `Money`, `Address`, `Peer`, `PeerInput`, `AddressInput`

**Uwaga:** nie wklejać pod `components.headers`. Po edycji:

```bash
php tools/contract/hash-openapi.php
# update contract-lock openapiSha256 + implementedCount: 6
composer contract-check
```

`operationsCount` nadal **37**.

## 3. Coverage

```json
{
  "schemaVersion": 1,
  "operationsCount": 37,
  "implementedCount": 6,
  "implementedOperations": [
    { "operationId": "getOrganizationsV1", "publicMethod": "OrganizationsResource::list()" },
    { "operationId": "getOrganizationByIdV1", "publicMethod": "OrganizationsResource::get()" },
    { "operationId": "getOrganizationStatisticsV1", "publicMethod": "OrganizationsResource::statistics()" },
    { "operationId": "createOrganizationShipmentV1", "publicMethod": "ShipmentsResource::create()" },
    { "operationId": "getShipmentByIdV1", "publicMethod": "ShipmentsResource::get()" },
    { "operationId": "getOrganizationShipmentsV1", "publicMethod": "ShipmentsResource::list()" }
  ]
}
```

## 4. `operations.json`

Trzy shipment ops: `"sdkStatus": "implemented"` (org zostają implemented).

## 5. `contract-lock.json`

- `implementedCount: 6`  
- nowy `openapiSha256`  
- `checkedAt` na dzień wdrożenia  

## 6. Testy Contract

Istniejące asserty coverage count zaktualizować z 3 → **6** (jak w fazie 05 po org).  
Bez hardcoded OAS sha.
