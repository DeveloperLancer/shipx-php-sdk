# Faza 13 — OpenAPI + contract

## 1. Paths (5) — Bearer

```yaml
/v1/organizations/{organization_id}/mpks:
  get: getOrganizationMpksV1
  post: createOrganizationMpkV1

/v1/mpks/{mpk_id}:
  get: getMpkByIdV1
  put: updateMpkV1

/v1/organizations/{organization_id}/reports/cod:
  get: getOrganizationCodReportV1   # binary
```

Parameters: reuse `OrganizationIdPath`; dodaj `MpkIdPath`.  
COD query params: `start_date`, `end_date`, `format` (required).  
COD response: binary (`text/csv`, `application/octet-stream`, …) — wzorzec jak `LabelBinary` **lub** `ReportBinary`.

Descriptions:

- MPK name unique per org; max 255  
- Historical: renaming MPK does not change past shipment assignments  
- Shipment field `mpk` = **name** string  
- COD = settlement download; SDK returns bytes only  

## 2. Schemas

- `Mpk`  
- `MpkWriteRequest`  
- `MpkCollection` / page wrapper (jak inne kolekcje)  
- `CodReportFormat` (string; known `csv`)  

## 3. Coverage

`implementedCount: 37`:

| operationId | publicMethod |
|---|---|
| `getOrganizationMpksV1` | `MpksResource::list()` |
| `createOrganizationMpkV1` | `MpksResource::create()` |
| `getMpkByIdV1` | `MpksResource::get()` |
| `updateMpkV1` | `MpksResource::update()` |
| `getOrganizationCodReportV1` | `ReportsResource::cod()` |

`operations.json`: 5× `sdkStatus: implemented`.

## 4. Lock + formal-decisions

```bash
php tools/contract/hash-openapi.php
# paste → contract-lock.openapiSha256
# implementedCount: 37
```

Dopisz:

| ID | Treść (skrót) |
|---|---|
| **FORMAL-033** | Shipment `mpk` field is the MPK **name** string (not `MpkId`); MPK dictionary CRUD uses `MpkId` only in resource paths. |
| **FORMAL-034** | COD report is a binary download via extended BinaryResponseDecoder into `DownloadedReport`; the SDK does not parse CSV rows. |
| **FORMAL-035** | COD report requires query params `start_date`, `end_date`, and `format`. |
| **FORMAL-036** | MPK has no DELETE endpoint in the inventory; the SDK does not invent one. |

## 5. ContractArtifactsTest

- `implementedCount` **32 → 37**  
- formal range **1..32 → 1..36**  
- `assertCount(37, implementedOperations)`  
