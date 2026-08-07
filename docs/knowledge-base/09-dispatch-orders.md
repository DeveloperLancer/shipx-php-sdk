# 09 — Dispatch Orders (zlecenia odbioru)

Zamówienie kuriera po odbiór przesyłek spod wskazanego adresu (gdy brak stałego zlecenia / inna lokalizacja).

## Statusy DO

| Status | Opis |
|---|---|
| `new` | Utworzone, jeszcze nie przekazane |
| `sent` | Przekazane do realizacji |

Usuwanie możliwe tylko w `new` / `sent`.

## Endpoints

| Method | Path | Opis |
|---|---|---|
| `POST` | `/v1/organizations/:org_id/dispatch_orders` | Utworzenie |
| `GET` | `/v1/organizations/:org_id/dispatch_orders` | Lista (+ filtry) |
| `GET` | `/v1/dispatch_orders/:id` | Szczegóły |
| `DELETE` | `/v1/dispatch_orders/:id` | Usunięcie |
| `POST` | `/v1/organizations/:org_id/dispatch_orders/:id/comment` | Dodaj komentarz |
| `PUT` | `.../comment` | Edytuj komentarz |
| `DELETE` | `.../comment` | Usuń komentarz |

## Create — wymagania

```json
{
  "shipments": ["1", "2"],
  "comment": "opcjonalnie",
  "name": "Nazwa punktu odbioru",
  "phone": "505404202",
  "email": "sample@email.com",
  "address": {
    "street": "Malborska",
    "building_number": "130",
    "city": "Krakow",
    "post_code": "31-209",
    "country_code": "PL"
  }
}
```

| Pole | Wymagane |
|---|---|
| `shipments` | Tak — ID przesyłek w statusie `confirmed`, bez innego DO |
| `address` | Tak |
| `name` | Tak |
| `phone` | Tak |
| `email` | Nie |
| `comment` | Nie (przy update — tak) |
| `office_hours` | Nie |

Przesyłki muszą być **tej samej kategorii**: wszystkie locker **albo** wszystkie courier (inaczej `various_types_of_carrie`).

Operacja async — numer zlecenia w `external_id` (po odświeżeniu szczegółów).

Debit: `price` = `null`.

## Filtry listy

`?status=new` / `?status=new,sent` / `?tracking_number=...`

## Błędy

`validation_failed`, `invalid_range`, `dispatch_point_and_address_cannot_be_mixed`,
`already_dispatched`, `various_types_of_carrie`, `invalid_status`
