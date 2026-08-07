# 16 — MPK + COD reports

## MPK (miejsce powstania kosztów)

Słownik użytkownika (np. dział marketingu / logistyki) do rozliczeń kosztów.  
Źródło: [Place of cost creation (MPK)](https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153488/Place+of+cost+creation+MPK).

| Pole | Typ | Uwagi |
|---|---|---|
| `id` | int | Unikalne id |
| `name` | string | Unique w organizacji; max 255 |
| `description` | string | Wymagane przy create/update |
| `created_at` / `updated_at` | DateTime | |

**Shipment:** pole `mpk` na przesyłce to **nazwa** (`Mpk.name`), nie id. MPK musi istnieć w org.  
Zmiana nazwy MPK **nie** zmienia historycznych przypisań na przesyłkach.

### Endpointy

| Method | Path |
|---|---|
| `GET` | `/v1/organizations/{organization_id}/mpks` |
| `POST` | `/v1/organizations/{organization_id}/mpks` |
| `GET` | `/v1/mpks/{mpk_id}` |
| `PUT` | `/v1/mpks/{mpk_id}` |

Brak DELETE w oficjalnym inwentarzu — SDK nie implementuje delete.

Create/Update body: `{ "name": "...", "description": "..." }` (oba wymagane).

## COD report

Raport pobrań (binary, typowo CSV) do rozliczeń.

| Method | Path |
|---|---|
| `GET` | `/v1/organizations/{organization_id}/reports/cod` |

### Query (wymagane)

| Param | Format | Uwagi |
|---|---|---|
| `start_date` | `Y-m-d` | |
| `end_date` | `Y-m-d` | |
| `format` | string | MVP: `csv` |

Accept: `*/*`. Sukces = bytes (Content-Type + opcjonalny Content-Disposition).  
SDK **nie** parsuje wierszy CSV — aplikacja zapisuje / przetwarza plik.

Oficjalna strona COD w Confluence bywa archiwizowana; parametry potwierdzone z klientów społecznościowych + weryfikacja przy smoke. Zobacz [sources.md](sources.md).
