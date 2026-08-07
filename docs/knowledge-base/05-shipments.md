# 05 — Shipments

Serce API. Przesyłka = nadawca + odbiorca + paczka(i) + usługa + opcjonalnie COD/ubezpieczenie/custom attrs.

## Tryby tworzenia

### 1. Simplified mode (rekomendowany)

Podajesz `service` → API samo wybiera ofertę i kupuje (prepaid: pobranie środków; postpaid: potwierdzenie).

```http
POST /v1/organizations/:organization_id/shipments
```

**Asynchroniczne:** odpowiedź z `status: created`, bez tracking number. Potem poll / webhook.

### 2. Offer mode

Tworzysz bez `service` → async przygotowanie ofert (`offers_prepared`) → wybór oferty → płatność.
Oferty wygasają po **5 minutach**.

SDK MVP: simplified. Offer mode jako osobny resource API później.

## Kluczowe endpointy

| Method | Path | Opis |
|---|---|---|
| `POST` | `/v1/organizations/:org_id/shipments` | Utworzenie |
| `GET` | `/v1/shipments/:id` | Szczegóły |
| `GET` | `/v1/organizations/:org_id/shipments` | Lista (filtry) |
| `DELETE` / cancel | (patrz docs cancellation) | Anulowanie w `created` / `offers_prepared` |

Przesyłki utworzone w panelu Manager **nie** są widoczne w API.

## Parametry create (simplified) — payload

| Pole | Wymagane | Uwagi |
|---|---|---|
| `receiver` | Tak* | *nie przy `is_return=true` |
| `sender` | Nie | Domyślnie dane organizacji |
| `parcels` | Tak | 1–1000; multipack tylko kurier (max 99 w praktyce FAQ) |
| `service` | Tak | np. `inpost_locker_standard` |
| `custom_attributes` | Często | `target_point` wymagany dla paczkomatu |
| `cod` | Nie | Ubezpieczenie ≥ COD |
| `insurance` | Często | Wymagane przy COD dla usług kurierskich |
| `reference` | Nie | 3–100 znaków |
| `comments` | Nie | 3–100 |
| `additional_services` | Nie | `sms`, `email`, `saturday` |
| `is_return` | Nie | Zamienia sender/receiver |
| `only_choice_of_offer` | Nie | `true` = wybór bez płatności |
| `mpk` | Nie | **Nazwa** MPK (`Mpk.name`), nie id; MPK musi istnieć w org |
| `end_of_week_collection` | Nie | Weekend — tylko 24/7 lockery |

### Receiver — reguły

**Paczkomat:** `phone` + `email` (adres nie wymagany).

**Kurier:** `phone` + (`company_name` **lub** `first_name`+`last_name`) + `address`.

### custom_attributes (ważne)

| Attr | Opis |
|---|---|
| `target_point` | Paczkomat/POP odbioru, np. `KRA012` |
| `dropoff_point` | Punkt nadania — wymagany przy `sending_method` = `pok` / `courier_pok` / `parcel_locker` |
| `sending_method` | Sposób nadania |

Jeśli `target_point` to PaczkoPunkt (`POP-...`), usługa może zostać zmieniona na `inpost_locker_customer_service_point`.

### Parcels

Opcja A — template (paczkomat/często C2C):

```json
"parcels": { "template": "small" }
```

lub tablica:

```json
"parcels": [{ "template": "medium" }]
```

Templates: `small` (A), `medium` (B), `large` (C) — mapowanie gabarytów.

Opcja B — wymiary (kurier):

```json
"parcels": [{
  "id": "pkg-1",
  "dimensions": { "length": "80", "width": "360", "height": "640", "unit": "mm" },
  "weight": { "amount": "25", "unit": "kg" },
  "is_non_standard": false
}]
```

`id` w create = identyfikator do błędów walidacji (nie mylić z persisted id).

## Struktura odpowiedzi Shipment (pola)

| Pole | Typ | Opis |
|---|---|---|
| `id` | int | ID ShipX |
| `status` | string | Aktualny status |
| `tracking_number` | string\|null | Po potwierdzeniu |
| `return_tracking_number` | string\|null | Przy `returned_to_sender` |
| `service` | string | Usługa |
| `reference` | string | Ref |
| `is_return` | bool | Zwrot |
| `sending_method` | string | Duplikat custom_attributes |
| `end_of_week_collection` | bool | Weekend |
| `comments` / `mpk` | string | `mpk` = nazwa słownika MPK |
| `additional_services` | string[] | |
| `custom_attributes` | object | |
| `cod` / `insurance` | MoneyData | `{ amount, currency }` |
| `sender` / `receiver` | Peer | |
| `selected_offer` | Offer\|null | |
| `offers` | Offer[] | |
| `transactions` | Transaction[] | |
| `parcels` | Parcel[] | |
| `created_at` / `updated_at` | datetime | |

### Offer statuses

`in_preparation`, `available`, `unavailable`, `selected`, `bought`, `expired`

### Transaction statuses

`initiated`, `success`, `failure`

## Przykład: paczkomat standard (simplified)

```json
{
  "receiver": {
    "first_name": "Jan",
    "last_name": "Kowalski",
    "email": "test@inpost.pl",
    "phone": "111222333"
  },
  "parcels": [{ "template": "small" }],
  "service": "inpost_locker_standard",
  "custom_attributes": {
    "target_point": "KRA012",
    "sending_method": "dispatch_order"
  },
  "insurance": { "amount": 25, "currency": "PLN" },
  "cod": { "amount": 12.5, "currency": "PLN" },
  "reference": "ORDER-123"
}
```

## Anulowanie

Możliwe w statusach `created` lub `offers_prepared`. Inaczej `invalid_action`.
Niewykorzystana etykieta anulowana po **45 dniach** (systemowo).

## Debit / postpaid

Dla klientów debit `rate` w ofercie = `null` (ceny nie zwracane).

## Czas odpowiedzi

- Prod: do ~2s
- Sandbox: często >2s — aplikacja powinna mieć dłuższy timeout HTTP
