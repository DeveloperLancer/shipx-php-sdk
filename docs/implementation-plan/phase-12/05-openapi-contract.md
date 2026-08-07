# Faza 12 — OpenAPI + contract

## 1. OpenAPI (3.0.3) — tylko schemas

Dodaj pod `components.schemas` (przykładowe nazwy — trzymaj spójne z PHP):

- `WebhookEnvelope`  
- `WebhookEvent` (string + description known values)  
- `ShipmentConfirmedPayload`  
- `ShipmentStatusChangedPayload`  
- `OffersPreparedPayload`  
- opcjonalnie `UnknownWebhookPayload` (description only / free-form object)

Description na envelope / info:

- Not client HTTP operations; URL configured in Parcel Manager  
- Source IP CIDR `91.216.25.0/24`  
- No HMAC documented  
- `event_ts` format example from KB  

**Zakazy (D282):**

- keyword `webhooks:` (OAS 3.1)  
- path `/webhooks` lub jakikolwiek webhook path  
- zmiana `operationsCount`  

Lock sha bump po edycji YAML:

```bash
php tools/contract/hash-openapi.php
```

## 2. Coverage / operations

- `implementedCount` = **32** (bez zmian)  
- `operationsCount` = **37**  
- Ops `later` (MPK ×4 + COD) pozostają planned → faza 13  
- Webhooks **nie** dodawać do `operations.json`

`ContractArtifactsTest`: `implementedCount` nadal 32; formal range **1..32** (po dopisaniu FORMAL-029…032).

## 3. formal-decisions (FORMAL-029…032)

Dopisz (treść angielska, jak dotychczas):

| ID | Treść (skrót) |
|---|---|
| **FORMAL-029** | Webhook parsing is library-only (DTO/parser/IP helper); SDK does not expose webhook HTTP paths or count webhooks as client operations (`operationsCount` unchanged). |
| **FORMAL-030** | Unknown webhook `event` values parse successfully into an envelope with `UnknownWebhookPayload`; they do not throw. |
| **FORMAL-031** | Webhook `event_ts` uses InPost docs format (`Y-m-d H:i:s O`, e.g. `2020-03-20 15:08:06 +0100`), distinct from ISO-8601 response date-times. |
| **FORMAL-032** | No HMAC verification in SDK; integrators should allowlist source CIDR `91.216.25.0/24` (helper provided). |

## 4. Sync checklist

6.1. Coverage = PHP po 11 (32).  
6.2. Każdy `implemented` ma metodę + Unit + OAS path (już).  
6.3. README „Not in 0.1 / later”: MPK + COD report.  
6.4. Lock sha.  
6.5. formal 1..32.  
6.6. **Nie** zmieniać count 37.
