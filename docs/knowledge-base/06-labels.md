# 06 — Labels (etykiety)

## Warunki

- Przesyłka w statusie **`confirmed` lub późniejszym**
- Token należy do **nadawcy** przesyłki
- Inaczej: `invalid_action`

## Single label

```http
GET /v1/shipments/:shipment_id/label?format=pdf&type=normal
```

| Param | Wartości | Default |
|---|---|---|
| `format` | `Pdf`, `Zpl`, `Epl` (case wg docs — w praktyce też lowercase) | Pdf |
| `type` | `normal`, `A6`, `dpi300` | normal (kurier → A6) |

`dpi300` tylko dla ZPL + wybrane usługi locker/allegro/c2c.

**Uwaga EPL:** kurier → EPL; locker/allegro → EPL2.

Response: **binary** (nie JSON) — PDF / ZPL / EPL / czasem ZIP.

## Bulk labels

Max **100** etykiet naraz.

```http
GET /v1/organizations/:org_id/shipments/labels?format=zpl&shipment_ids[]=1&shipment_ids[]=2
```

lub

```http
POST /v1/organizations/:org_id/shipments/labels
Content-Type: application/json

{
  "type": "A6",
  "format": "pdf",
  "shipment_ids": [41938, 41937]
}
```

Jeśli różne usługi → ZIP z plikami per usługa; ta sama usługa → jeden plik.

## SDK

Metody powinny zwracać:

```php
LabelResponse {
  string $content;      // binary
  string $contentType;  // application/pdf, ...
  string $format;
}
```

Nie zapisywać na dysk w SDK — aplikacja decyduje o storage.

## Limity znaków na etykiecie (FAQ)

- `company_name`: 26
- `street` + `building_number`: 56 łącznie
- `city`: 23
- `first_name` + `last_name`: 21 łącznie
- `reference`: 100
- Brak unicode (kanji, cyrylica itd.)
