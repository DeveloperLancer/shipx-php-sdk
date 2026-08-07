# Faza 07 — OpenAPI + contract

## 1. Paths (3)

### Single

`GET /v1/shipments/{shipment_id}/label`  
`operationId: getShipmentLabelV1`  
Parameters: `ShipmentIdPath`, `LabelFormatQuery`, `LabelTypeQuery` (optional).  
Response 200: binary multi-content (poniżej).  
Errors: jak pozostałe ops (problem+json refs).

### Bulk GET

`GET /v1/organizations/{organization_id}/shipments/labels`  
`operationId: getOrganizationShipmentLabelsV1`  
Parameters: org path, `shipment_ids` (array query), format, optional type.

### Bulk POST

`POST /v1/organizations/{organization_id}/shipments/labels`  
`operationId: createOrganizationShipmentLabelsV1`  
Body schema: `LabelBulkDownloadRequest` (`format`, `shipment_ids`, optional `type`).

## 2. Binary response content

```yaml
responses:
  '200':
    description: Label binary (PDF, ZPL, EPL, or ZIP when mixed services)
    content:
      application/pdf:
        schema: { type: string, format: binary }
      application/zip:
        schema: { type: string, format: binary }
      application/octet-stream:
        schema: { type: string, format: binary }
      text/plain:
        schema: { type: string, format: binary }
```

Descriptions (OAS):

- Prerequisite: shipment `confirmed`+; else `invalid_action`  
- Max 100 ids  
- EPL vs EPL2 note  
- ZIP when mixed services  

## 3. Parameters / schemas

- `LabelFormat` enum: `pdf`, `zpl`, `epl`  
- `LabelType` enum: `normal`, `A6`, `dpi300`  
- `LabelBulkDownloadRequest` object  

Schemy **tylko** pod `components.schemas` (nie pod `headers`).

## 4. Coverage

`implementedCount: 9` — dopisz:

| operationId | publicMethod |
|---|---|
| `getShipmentLabelV1` | `LabelsResource::download()` |
| `getOrganizationShipmentLabelsV1` | `LabelsResource::downloadMany(LabelBulkMethod::Get)` |
| `createOrganizationShipmentLabelsV1` | `LabelsResource::downloadMany(LabelBulkMethod::Post)` |

Trzy ops → `sdkStatus: implemented` w `operations.json` (phase pozostaje 7).

## 5. Lock + formal-decisions

```bash
php tools/contract/hash-openapi.php
# wklej openapiSha256; implementedCount: 9
```

`formal-decisions.json` — dopisz m.in.:

- FORMAL-011: Label `format` wire lowercase  
- FORMAL-012: Binary success responses decoded by BinaryResponseDecoder (not JSON)  
- FORMAL-013: Bulk labels max 100; no disk write in library  
- FORMAL-014: Query list params encoded as `key[]=` via QueryString  

## 6. ContractArtifactsTest

Oczekiwany `implementedCount` **6 → 9** (jak w fazie 06 bump).
