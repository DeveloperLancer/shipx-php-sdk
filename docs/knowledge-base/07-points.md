# 07 — Points (Paczkomaty / PaczkoPunkty)

Zasób lokalizacji usług InPost: Paczkomaty, PaczkoPunkty (POP), oddziały.

Alternatywa UI: **Geowidget V5** (poza SDK). Points API = dane do własnej listy/mapy.

## Endpoints

| Method | Path | Opis |
|---|---|---|
| `GET` | `/v1/points` | Lista / wyszukiwanie (paginacja) |
| `GET` | `/v1/points/:point_name` | Szczegóły (np. `/v1/points/KRA012`) |
| `GET` | `/v1/points?name=KRA012` | Alternatywa wyszukiwania po name |

Auth: Bearer token (ShipX + Points).

## Typy punktów (`type`)

| Type | Opis |
|---|---|
| `parcel_locker` | Fizyczny paczkomat **i** punkty z możliwością nadania paczkomatowego |
| `parcel_locker_only` | Tylko fizyczny Paczkomat |
| `pop` | Wszystkie PaczkoPunkty |
| `parcel_locker_superpop` | Punkty z funkcją nadania |

## partner_id

| Value | Znaczenie |
|---|---|
| `0` | Paczkomat |
| `33` | PaczkoPunkt z odbiorem paczkomatowym |
| `30` | PaczkoPunkt tylko nadanie (bez odbioru locker) |

## Kluczowe pola Point

`name`, `display_name`, `type[]`, `status`, `location{lat,lng}`, `opening_hours`,
`address`, `address_details`, `functions[]`, `payment_available`, `location_247`,
`is_next`, `image_url`, `easy_access_zone`, `supported_locker_temperatures`, …

`location_247: true` — punkty pod **Weekend shipments**.

## Search / filters (query)

| Param | Przykład |
|---|---|
| `name` | `?name=KRA02APP` / comma list |
| `type` | `?type=parcel_locker` |
| `functions` | `?functions=parcel_send` |
| `payment_available` | `?payment_available=true` |
| `location_247` | `?location_247=true` |
| `city` / `post_code` / `province` | |
| `relative_point` | `?relative_point=52.123,19.321` |
| `relative_post_code` | `?relative_post_code=11-111` |
| `max_distance` | metry, default 10000, max 50000 |
| `limit` | z relative_* |
| `sort_by` | `name`, `distance_to_relative_point`, `status` |
| `sort_order` | `asc` / `desc` |
| `page` / `per_page` | default 25, max 500 |
| `fields` | sparse fieldset |
| `updated_from` / `updated_to` | sync deltas |
| `is_next` | NEXT APM |
| `supported_locker_temperatures` | `4` / `20` |

## Typowe konfiguracje checkout (z docs)

| Cel | Query |
|---|---|
| Paczkomaty do odbioru | `/v1/points?type=parcel_locker` |
| Z COD w punkcie | `...&payment_available=true` |
| Weekend | `...&location_247=true` lub `type=parcel_locker_only` |
| Punkty nadania | `?functions=parcel_send` |

## Pagination meta

Points zwraca też `total_pages` (poza standardowym `count`/`page`/`per_page`).
