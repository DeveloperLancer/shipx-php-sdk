# 15 — Inwentarz endpointów ShipX API

Kompletna (na ile pozwala oficjalna dokumentacja Confluence) lista operacji HTTP ShipX PL `/v1`.

**Źródło prawdy do coverage SDK + OpenAPI.**  
Statusy implementacji aktualizować wraz z fazami (`planned` → `in-openapi` → `implemented`).

Uwaga: InPost nie publikuje OpenAPI — lista zbudowana z docs Confluence (2026-08). Mogą istnieć niedokumentowane / deprecated endpointy; weryfikować Postman collection przy implementacji.

Webhooks (push InPost → klient) **nie** są endpointami SDK do wywoływania — osobna sekcja na końcu.

---

## Legenda

| Kolumna | Znaczenie |
|---|---|
| Auth | `Bearer` / `public` |
| Faza | Docelowa faza planu implementacji |
| Priorytet | `MVP` / `next` / `later` |

---

## Organizations

| Method | Path | Auth | Faza | Priorytet | operationId (propozycja) |
|---|---|---|---|---|---|
| `GET` | `/v1/organizations` | Bearer | 05 | MVP | `getOrganizationsV1` |
| `GET` | `/v1/organizations/{organization_id}` | Bearer | 05 | MVP | `getOrganizationByIdV1` |
| `GET` | `/v1/organizations/{organization_id}/statistics` | Bearer | 05 | MVP | `getOrganizationStatisticsV1` |

---

## Shipments — CRUD / simplified / offer

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `POST` | `/v1/organizations/{organization_id}/shipments` | Bearer | 06 | MVP | `createOrganizationShipmentV1` |
| `GET` | `/v1/shipments/{shipment_id}` | Bearer | 06 | MVP | `getShipmentByIdV1` |
| `GET` | `/v1/organizations/{organization_id}/shipments` | Bearer | 06 | MVP | `getOrganizationShipmentsV1` |
| `PUT` | `/v1/shipments/{shipment_id}` | Bearer | 11 | next | `updateShipmentV1` |
| `DELETE` | `/v1/shipments/{shipment_id}` | Bearer | 11 | next | `deleteShipmentV1` |
| `POST` | `/v1/shipments/{shipment_id}/select_offer` | Bearer | 11 | next | `selectShipmentOfferV1` |
| `POST` | `/v1/shipments/{shipment_id}/buy` | Bearer | 11 | next | `buyShipmentV1` |
| `POST` | `/v1/organizations/{organization_id}/shipments/select_offers` | Bearer | 11 | next | `selectOrganizationShipmentOffersV1` |
| `POST` | `/v1/organizations/{organization_id}/shipments/bulk_buy` | Bearer | 11 | next | `bulkBuyOrganizationShipmentsV1` |

Uwagi:

- Create działa w **simplified** (z `service`) i **offer mode** (bez `service`) — ten sam path.
- `GET .../shipments` — bogate filtry/sort (search & sorting docs).
- Buy/select są **async** (jak create) — SDK bez pollingu.

---

## Labels

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `GET` | `/v1/shipments/{shipment_id}/label` | Bearer | 07 | MVP | `getShipmentLabelV1` |
| `GET` | `/v1/organizations/{organization_id}/shipments/labels` | Bearer | 07 | MVP | `getOrganizationShipmentLabelsV1` |
| `POST` | `/v1/organizations/{organization_id}/shipments/labels` | Bearer | 07 | MVP | `createOrganizationShipmentLabelsV1` |

Binary: PDF / ZPL / EPL / ZIP.

---

## Batches

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `POST` | `/v1/organizations/{organization_id}/batches` | Bearer | 11 | next | `createOrganizationBatchV1` |
| `GET` | `/v1/batches/{batch_id}` | Bearer | 11 | next | `getBatchByIdV1` |

Async per-shipment + webhooks per przesyłka.

---

## Dispatch Orders

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `POST` | `/v1/organizations/{organization_id}/dispatch_orders` | Bearer | 10 | MVP | `createOrganizationDispatchOrderV1` |
| `GET` | `/v1/organizations/{organization_id}/dispatch_orders` | Bearer | 10 | MVP | `getOrganizationDispatchOrdersV1` |
| `GET` | `/v1/dispatch_orders/{dispatch_order_id}` | Bearer | 10 | MVP | `getDispatchOrderByIdV1` |
| `DELETE` | `/v1/dispatch_orders/{dispatch_order_id}` | Bearer | 10 | MVP | `deleteDispatchOrderV1` |
| `POST` | `/v1/organizations/{organization_id}/dispatch_orders/{dispatch_order_id}/comment` | Bearer | 10 | MVP | `createDispatchOrderCommentV1` |
| `PUT` | `/v1/organizations/{organization_id}/dispatch_orders/{dispatch_order_id}/comment` | Bearer | 10 | MVP | `updateDispatchOrderCommentV1` |
| `DELETE` | `/v1/organizations/{organization_id}/dispatch_orders/{dispatch_order_id}/comment` | Bearer | 10 | MVP | `deleteDispatchOrderCommentV1` |
| `GET` | `/v1/dispatch_orders/{dispatch_order_id}/printout` | Bearer | 11 | later | `getDispatchOrderPrintoutV1` |
| `GET` | `/v1/organizations/{organization_id}/dispatch_orders/printouts` | Bearer | 11 | later | `getOrganizationDispatchOrderPrintoutsV1` |

Printouts = binary PDF/ZIP (manifesty).

---

## Points

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `GET` | `/v1/points` | Bearer* | 09 | MVP | `getPointsV1` |
| `GET` | `/v1/points/{point_name}` | Bearer* | 09 | MVP | `getPointByNameV1` |

\*Docs wskazują token Points/ShipX; potwierdzić empirycznie w sandbox.

---

## Tracking / Statuses / Services (publiczne)

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `GET` | `/v1/tracking/{tracking_number}` | public | 08 | MVP | `getTrackingByNumberV1` |
| `GET` | `/v1/tracking/{tracking_number}/service_history` | public | 08 | MVP | `getTrackingServiceHistoryV1` |
| `GET` | `/v1/statuses` | public | 08 | MVP | `getStatusesV1` |
| `GET` | `/v1/services` | public | 08 | MVP | `getServicesV1` |

`GET /v1/services` — dodać do fazy 08 (słownik usług; naturalne obok statuses).

---

## MPK (miejsce powstania kosztów)

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `GET` | `/v1/organizations/{organization_id}/mpks` | Bearer | 13* | later | `getOrganizationMpksV1` |
| `POST` | `/v1/organizations/{organization_id}/mpks` | Bearer | 13* | later | `createOrganizationMpkV1` |
| `GET` | `/v1/mpks/{mpk_id}` | Bearer | 13* | later | `getMpkByIdV1` |
| `PUT` | `/v1/mpks/{mpk_id}` | Bearer | 13* | later | `updateMpkV1` |

\*Faza 13 = [phase-13-mpk-cod-report.md](../implementation-plan/phase-13-mpk-cod-report.md) → [`phase-13/`](../implementation-plan/phase-13/); **wdrożone** (`sdkStatus: implemented`, coverage 37/37). Priorytet `later` w tabeli to etykieta historyczna z inwentarza.

---

## Reports

| Method | Path | Auth | Faza | Priorytet | operationId |
|---|---|---|---|---|---|
| `GET` | `/v1/organizations/{organization_id}/reports/cod` | Bearer | 13* | later | `getOrganizationCodReportV1` |

Binary/CSV.

---

## Podsumowanie liczbowe

| Grupa | Liczba path+method |
|---|---|
| Organizations | 3 |
| Shipments (+ offer/buy) | 9 |
| Labels | 3 |
| Batches | 2 |
| Dispatch Orders (+ comments + printouts) | 9 |
| Points | 2 |
| Tracking / Statuses / Services | 4 |
| MPK | 4 |
| Reports | 1 |
| **Razem** | **37** |

MVP (priorytet MVP): **~24** operacje (fazy 05–10 + services w 08).  
Next (faza 11): update/cancel/select/buy/bulk/batches/printouts — **wdrożone**.  
Later (faza 13): MPK + COD report — **wdrożone**; cały inwentarz **37/37**.

---

## Webhooks (nie są client calls)

Konfiguracja URL w Parcel Manager. Eventy (parsowanie = faza 12):

| Event | Opis |
|---|---|
| `shipment_confirmed` | Potwierdzenie + tracking_number |
| `shipment_status_changed` | Zmiana statusu (+ czasem return_tracking_number) |
| `offers_prepared` | Oferty gotowe (offer mode) |

IP źródła: `91.216.25.0/24`.

---

## Mapowanie na fazy (quick)

```
05  Organizations (3)
06  Shipments create/get/list (3)
07  Labels (3)
08  Tracking + Statuses + Services (4)
09  Points (2)
10  Dispatch Orders CRUD + comments (7)
11  Edit/cancel/select/buy/bulk + batches + printouts (~10)
12  Webhook DTO (0 HTTP client ops)
13  MPK + COD report (5)   ← [phase-13-mpk-cod-report.md](../implementation-plan/phase-13-mpk-cod-report.md) → [`phase-13/`](../implementation-plan/phase-13/)
```

---

## Zasady utrzymania

1. Nowy endpoint w docs InPost → dopisać tutaj **zanim** kod.
2. Implementacja w PHP ⇒ ten sam `operationId` w OpenAPI + `implementation-coverage.json`.
3. Nie oznaczać `implemented` bez Unit testu + wpisu OAS.
4. Przy wątpliwości path — sprawdzić Postman collection InPost + sandbox.

## Źródła Confluence (wybrane)

- Organizations, Shipment, Labels, Points, Tracking, Statuses, Services
- Dispatch Order, Printing dispatch orders, Searching DO
- Offer selection, Bulk offer selection, Paying, Bulk buy
- Shipment cancellation, Shipment edit, Batches
- MPK, Report COD
- Authorization / Query Collections (Postman)
