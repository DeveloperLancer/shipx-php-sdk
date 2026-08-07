# ShipX API — baza wiedzy (PHP SDK)

Wewnętrzna baza wiedzy pod budowę **SDK PHP 8.1+** dla InPost ShipX API.
To **nie jest dokumentacja użytkownika końcowego SDK** — to notatki implementacyjne.

## Zasada nadrzędna: SDK ≠ aplikacja

| SDK robi | Aplikacja / konsument SDK robi |
|---|---|
| Mapuje endpointy HTTP 1:1 | Orkiestruje procesy biznesowe |
| Wysyła request, zwraca DTO / Response | Polling statusu `created` → `confirmed` |
| Rzucanie wyjątków API | Retry, queue, cron, webhook receiver |
| Serializacja JSON / binary (etykiety) | UI Geowidget, worker'y, zapis do DB |

ShipX jest **asynchroniczne** (np. tworzenie przesyłki zwraca `status: created` bez `tracking_number`).
SDK **nie** czeka w tle — aplikacja polluje `GET /v1/shipments/:id` albo używa webhooków.

## Spis treści

1. [Przegląd API](01-overview.md)
2. [Środowiska i autoryzacja](02-environments-auth.md)
3. [Konwencje (headery, kolekcje, błędy)](03-conventions.md)
4. [Organizations](04-organizations.md)
5. [Shipments](05-shipments.md)
6. [Labels](06-labels.md)
7. [Points (Paczkomaty / PaczkoPunkty)](07-points.md)
8. [Tracking i Statuses](08-tracking-statuses.md)
9. [Dispatch Orders (zlecenia odbioru)](09-dispatch-orders.md)
10. [Webhooks](10-webhooks.md)
11. [Usługi, gabaryty, sending methods](11-services-sizes.md)
12. [Notatki projektowe SDK](12-sdk-design-notes.md)
13. [OpenAPI (deliverable)](13-openapi.md)
14. [Reference: von-halsky-php-sdk](14-reference-sdk.md)
15. [Inwentarz endpointów](15-endpoints-inventory.md)
16. [MPK + COD reports](16-mpk-reports.md)
17. [Źródła](sources.md)

## Plan implementacji

Wielofazowy plan (każda faza = osobny plik): [`../implementation-plan/`](../implementation-plan/README.md)

## Szybki flow (rekomendowany: simplified mode)

```
POST /v1/organizations/{orgId}/shipments   →  status=created, tracking_number=null
GET  /v1/shipments/{id}                    →  status=confirmed + tracking_number  (aplikacja!)
GET  /v1/shipments/{id}/label?format=pdf   →  binary PDF/ZPL/EPL
GET  /v1/tracking/{trackingNumber}         →  historia statusów (publiczne, bez tokena)
```

Opcjonalnie: `POST .../dispatch_orders` (odbiór przez kuriera), webhooki zamiast pollingu.
