# Faza 09 — OpenAPI + contract

## 1. Paths (2) — Bearer (global / nie `security: []`)

```yaml
/v1/points:
  get:
    operationId: getPointsV1
    parameters: [Page, PerPage, + all Point filters]
    responses:
      '200':
        schema: PointListResponse  # items + count/page/per_page/total_pages/href

/v1/points/{point_name}:
  get:
    operationId: getPointByNameV1
    parameters: [PointNamePath]
    responses:
      '200': { schema: Point }
```

Descriptions:

- Bearer required (ShipX + Points token)  
- Base host = ShipX Environment (not api.inpost.pl)  
- Geowidget = UI outside SDK  
- Prefer app-side cache; `updated_from` / `updated_to` for sync  
- `total_pages` present on list  

## 2. Schemas

- `GeoPoint` (`lat`, `lng`)  
- `Point` (core properties)  
- `PointListResponse` (paginated + `total_pages`)  
- `PointNamePath` parameter  

Schemy tylko pod `components.schemas`.

## 3. Coverage

`implementedCount: 15`:

| operationId | publicMethod |
|---|---|
| `getPointsV1` | `PointsResource::list()` |
| `getPointByNameV1` | `PointsResource::get()` |

`sdkStatus: implemented`.

## 4. Lock + formal-decisions

```bash
php tools/contract/hash-openapi.php
# implementedCount: 15
```

Dopisz:

- **FORMAL-019**: Points endpoints require Bearer (not publicExecutor)  
- **FORMAL-020**: Points use configured ShipX Environment base URL (not api.inpost.pl)  
- **FORMAL-021**: SDK does not embed Geowidget or cache Points data  

## 5. ContractArtifactsTest

- count **13 → 15**  
- formal **1..18 → 1..21**  
