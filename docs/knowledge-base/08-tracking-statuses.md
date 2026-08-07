# 08 — Tracking i Statuses

## Tracking

Publiczne — **bez Authorization**.

```http
GET /v1/tracking/:tracking_number
GET /v1/tracking/:tracking_number/service_history
```

### Ograniczenia

- **Sandbox:** tracking nie działa (puste / brak statusów)
- Dane dostępne **45 dni** od utworzenia przesyłki

### Struktura

```json
{
  "tracking_number": "...",
  "service": "inpost_locker_standard",
  "type": "inpost_locker_standard",
  "status": "delivered",
  "custom_attributes": {
    "size": "A",
    "target_machine_id": "KAT07A",
    "target_machine_detail": { "...": "..." }
  },
  "tracking_details": [
    {
      "status": "delivered",
      "origin_status": "DOR",
      "agency": null,
      "datetime": "2023-12-18T11:20:06.000+01:00"
    }
  ],
  "expected_flow": [],
  "created_at": "...",
  "updated_at": "..."
}
```

`tracking_details` — chronologicznie malejąco (najnowszy pierwszy).

### Błędy

- `404 resource_not_found`
- `400 uknown_tracking_number` (literówka w kluczu API)

Publiczny link tracking (UI InPost) — poza API; FAQ wskazuje URL tracking dla klientów.

## Statuses (słownik)

Publiczne — bez auth. Bez paginacji.

```http
GET /v1/statuses?lang=en_GB&shipment_type=inpost_locker_standard
```

| Param | Values |
|---|---|
| `lang` | `pl_PL` (default), `en_GB` |
| `shipment_type` | m.in. `inpost_locker_standard` (dostosowuje title/description) |

```json
{
  "name": "ready_to_pickup",
  "title": "...",
  "description": "..."
}
```

### Statusy cyklu życia (ważne dla SDK / aplikacji)

**Przed logistyką:**
`created` → `offers_prepared` → `offer_selected` → `confirmed`

**Logistyka (skrót):**
`dispatched_by_sender` → `collected_from_sender` / `taken_by_courier` →
`adopted_at_source_branch` → `sent_from_source_branch` → …
`out_for_delivery` → `ready_to_pickup` (locker) → **`delivered`**

**Problemy / końce:**
`returned_to_sender`, `canceled`, `undelivered`, `rejected_by_receiver`,
`avizo`, `claimed`, `redirect_to_box`, …

Pełna mapa `origin_status` ↔ `name` w docs Statuses (PPN=confirmed, DOR=delivered, ZDN=returned_to_sender, …).

Status końcowy rozliczeniowy: **`delivered`**.
