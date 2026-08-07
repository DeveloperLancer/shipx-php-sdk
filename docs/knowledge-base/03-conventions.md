# 03 — Konwencje API

## Request headers

| Header | Opis |
|---|---|
| `Authorization` | `Bearer {token}` — wymagany (oprócz Tracking/Statuses) |
| `Content-Type` | `application/json` |
| `X-User-Agent` | Nazwa klienta / platformy (opcjonalny) |
| `X-User-Agent-Version` | Wersja klienta (opcjonalny) |
| `X-Request-ID` | ID requestu do debugowania; jeśli podane — wraca w response |
| `Accept-Language` | Format błędów: `keys` \| `en_GB` \| `pl_PL` |

SDK powinno ustawiać `X-User-Agent` / `X-User-Agent-Version` (np. `shipx-php-sdk` + wersja pakietu) oraz pozwalać nadpisać `X-Request-ID` / `Accept-Language`.

## Response header

| Header | Opis |
|---|---|
| `X-Request-ID` | Echo lub wygenerowane ID — logować przy błędach |

## Kolekcje (paginacja)

```json
{
  "href": "https://api-shipx-pl.easypack24.net/v1/points",
  "count": 1024,
  "page": 10,
  "per_page": 100,
  "items": [ ... ]
}
```

Query: `?page=10` oraz `per_page` (w Points default 25, max 500).

W dokumentacji czasem literówka `page_page` — używać `per_page`.

SDK: klasa `PaginatedCollection<T>` z `items`, `count`, `page`, `perPage`, `href`.

## Błędy

```json
{
  "status": 400,
  "error": "validation_failed",
  "description": "Some of data sent in payload are invalid...",
  "details": {
    "email": ["invalid"]
  }
}
```

### Klucze `error`

| Key | Znaczenie |
|---|---|
| `resource_not_found` | Brak zasobu |
| `access_forbidden` | Brak dostępu / zły org/token |
| `invalid_parameter` | Zły parametr URI/query |
| `validation_failed` | Zły payload — szczegóły w `details` |
| `offer_expired` | Oferta wygasła |
| `invalid_action` | Niedozwolona akcja (np. label przed `confirmed`) |
| `label_generation_failed` | Błąd generowania etykiety |
| `label_template_not_found` | Brak szablonu etykiety |
| `token_invalid` | Brak dostępu do organizacji |
| `uknown_tracking_number` | Nieznany typ numeru (literówka w API: uknown) |
| `already_dispatched` | Przesyłka już w DispatchOrder |
| `various_types_of_carrie` | Mieszane typy carrierów w DO |
| `debt_collection` | Problemy rozliczeniowe postpaid |
| `trucker_ID_is_not_set_for_organization` | Brak podpiętej usługi kurierskiej |

### Validation keys w `details`

`required`, `too_short`, `too_long`, `not_a_number`, `not_an_integer`, `invalid`

Plus domenowe: `does_not_exist`, `invalid_box_machine_function`, itd. dla `target_point`.

### SDK exceptions

Mapować na wyjątki PHP:

- `ShipXException` (bazowy) — `status`, `error`, `description`, `details`, `requestId`
- `ValidationException`
- `NotFoundException`
- `ForbiddenException`
- `InvalidActionException`
- `RateLimitException` (jeśli wystąpi 429 — potwierdzić empirycznie)

## Async vs sync — krytyczne dla SDK

Po `POST .../shipments` (simplified):

- HTTP zwykle `201` / `200`
- `status` = `created`
- `tracking_number` = `null`
- `offers` / `selected_offer` / `transactions` mogą być puste

Aplikacja musi później:

1. Poll `GET /v1/shipments/{id}` aż `confirmed` (+ tracking), **albo**
2. Obsłużyć webhook `shipment_confirmed`

SDK **nie** implementuje wait-loop. Może najwyżej udostępnić helper dokumentacyjny / przykład, nie core API.
