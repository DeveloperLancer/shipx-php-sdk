# 04 — Organizations

Organizacja = firma z umową na usługi InPost. Kontekst większości operacji write.

## Endpoints

| Method | Path | Opis |
|---|---|---|
| `GET` | `/v1/organizations` | Lista organizacji dostępnych dla tokena |
| `GET` | `/v1/organizations/:id` | Szczegóły organizacji |
| `GET` | `/v1/organizations/:organization_id/statistics` | Liczniki przesyłek |

## Struktura (kluczowe pola)

```json
{
  "href": "...",
  "id": 1,
  "owner_id": 11,
  "name": "ShpiX",
  "tax_id": "PL1234567890",
  "bank_account_number": null,
  "carriers": ["inpost_locker", "inpost_letter", "inpost_courier"],
  "services": [
    "inpost_locker_standard",
    "inpost_courier_standard",
    "..."
  ],
  "address": { "street": "...", "building_number": "...", "city": "...", "post_code": "...", "country_code": "PL" },
  "invoice_address": null,
  "contact_person": { "email": null, "phone": null, "first_name": null, "last_name": null },
  "created_at": "...",
  "updated_at": "..."
}
```

`services` — źródło prawdy, jakie usługi token/org może używać przy create shipment.

## Statistics

```http
GET /v1/organizations/:organization_id/statistics
```

```json
{
  "to_send": 23,
  "in_logistics": 31,
  "delivered": 58
}
```

Grupowanie statusów:

- **to_send**: `created`, `offers_prepared`, `offer_selected`, `confirmed`
- **in_logistics**: od `dispatched_by_sender` … do `returned_to_sender` (pełna lista w docs)
- **delivered**: `delivered`

## Błędy

- `resource_not_found` — brak org
- `token_invalid` / `access_forbidden` — brak dostępu
