# Faza 08 — OpenAPI + contract

## 1. Paths (4) — każda z `security: []`

```yaml
/v1/tracking/{tracking_number}:
  get:
    operationId: getTrackingByNumberV1
    security: []
    …
/v1/tracking/{tracking_number}/service_history:
  get:
    operationId: getTrackingServiceHistoryV1
    security: []
    …
/v1/statuses:
  get:
    operationId: getStatusesV1
    security: []
    parameters: [lang, shipment_type]
    …
/v1/services:
  get:
    operationId: getServicesV1
    security: []
    …
```

Parameter `TrackingNumberPath` (string).

Responses 200:

- Tracking / history → JSON object schemas  
- Statuses / Services → JSON **array** schemas (`type: array`, items `$ref`)

Descriptions:

- No Authorization header required  
- Sandbox tracking unreliable / empty  
- Retention ~45 days  
- Upstream typo `uknown_tracking_number`  

## 2. Schemas (pod `components.schemas`)

- `Tracking`, `TrackingDetail`, `TrackingCustomAttributes`, `MachineDetail`  
- `TrackingServiceHistory`  
- `StatusDefinition`  
- `ServiceDefinition`, `AdditionalServiceDefinition`  
- `StatusList` / inline array OK  

## 3. Coverage

`implementedCount: 13` — dopisz:

| operationId | publicMethod |
|---|---|
| `getTrackingByNumberV1` | `TrackingResource::get()` |
| `getTrackingServiceHistoryV1` | `TrackingResource::serviceHistory()` |
| `getStatusesV1` | `StatusesResource::list()` |
| `getServicesV1` | `ServicesResource::list()` |

Cztery ops → `sdkStatus: implemented` (auth: `public` już w inventory).

## 4. Lock + formal-decisions

```bash
php tools/contract/hash-openapi.php
# openapiSha256 + implementedCount: 13
```

`formal-decisions.json` — dopisz:

- **FORMAL-015**: `ShipXClient::createPublic()` for tokenless public endpoints  
- **FORMAL-016**: Public operations never send Authorization (even on authenticated clients)  
- **FORMAL-017**: Sandbox tracking is unsupported / unreliable; documented only  
- **FORMAL-018**: Preserve upstream error key spelling `uknown_tracking_number`  

## 5. ContractArtifactsTest

- `implementedCount` **9 → 13**  
- formal range **1..14 → 1..18**  
