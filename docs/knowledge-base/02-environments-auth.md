# 02 — Środowiska i autoryzacja

## Base URLs

### Polska (PL) — główny target SDK

| Środowisko | URL |
|---|---|
| Production | `https://api-shipx-pl.easypack24.net` |
| Sandbox | `https://sandbox-api-shipx-pl.easypack24.net` |

### Włochy (IT) — opcjonalnie później

| Środowisko | URL |
|---|---|
| Production | `https://api-shipx-it.easypack24.net` |
| Sandbox/Stage | `https://stage-api-shipx-it.easypack24.net` |

Manager:

- Prod: https://manager.paczkomaty.pl
- Sandbox: https://sandbox-manager.paczkomaty.pl

## Token

Token generuje się samodzielnie w Parcel Manager → **Moje konto → API → API ShipX → Generuj**.

Można mieć do **10 tokenów**. Potrzebne też **Organization ID** (widoczne w zakładce API).

Instrukcja PDF: https://inpost.pl/sites/default/files/2022-03/instrukcja-konfiguracji-api-shipx.pdf

Starsza ścieżka: formularz wsparcia InPost.

### Header

```http
Authorization: Bearer {TOKEN}
Content-Type: application/json
```

Token należy do właściciela organizacji. Błędne org ID → często `403 access_forbidden`.

## Organization ID w ścieżce

Większość operacji write/list jest scoped do organizacji:

```
POST /v1/organizations/:organization_id/shipments
GET  /v1/organizations/:organization_id/shipments
GET  /v1/organizations/:organization_id/dispatch_orders
GET  /v1/organizations/:organization_id/shipments/labels
```

Szczegóły pojedynczej przesyłki po ID (bez org w path):

```
GET /v1/shipments/:id
GET /v1/shipments/:id/label
```

## Points auth

Od pewnego czasu Points też wymaga tokena (ten sam token ShipX z listy „API ShipX oraz API Points”).
Dokumentacja czasem pokazuje `https://api.inpost.pl/v1/points` — w praktyce Points są dostępne też przez ShipX host (`api-shipx-pl...`). SDK powinno używać skonfigurowanego `baseUri`.

## Konfiguracja klienta SDK (docelowa)

```php
$client = new ShipXClient(
    token: getenv('SHIPX_TOKEN'),
    organizationId: (int) getenv('SHIPX_ORG_ID'),
    environment: Environment::Sandbox, // lub Production / custom baseUri
);
```

SDK trzyma token w pamięci procesu — nie odświeża OAuth (token z Managera jest long-lived API key style Bearer).
