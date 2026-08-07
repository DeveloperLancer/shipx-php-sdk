# Faza 06 — Overview

## Cel

Rdzeń biznesowy SDK: **create / get / list** przesyłek w trybie **simplified** (`service` wymagane).

- **Bez** wait/poll na `confirmed`
- **Bez** offer select/buy, cancel, labels
- Wzorzec z fazy 05 kopiujemy 1:1: Resource → Executor → Decoder → Hydrator → `ApiResponse` + OAS + coverage

| Method | Path | operationId | Public method |
|---|---|---|---|
| `POST` | `/v1/organizations/{organization_id}/shipments` | `createOrganizationShipmentV1` | `ShipmentsResource::create()` |
| `GET` | `/v1/shipments/{shipment_id}` | `getShipmentByIdV1` | `ShipmentsResource::get()` |
| `GET` | `/v1/organizations/{organization_id}/shipments` | `getOrganizationShipmentsV1` | `ShipmentsResource::list()` |

Coverage po fazie: **6/37** (3 org + 3 shipments).

## Stan wejściowy (po fazie 05)

| Element | Stan | Uwaga dla 06 |
|---|---|---|
| `OrganizationsResource` + test helper Fake | Gotowe | Skopiuj wzorzec do `ShipmentsResource` |
| `execute` / `executeDto` / `executeJson` | Gotowe | create → `executeDto` |
| `PeerInput`, `Money`, `AddressInput`, `Page`/`PageResult` | Gotowe | Reużyć w request/response |
| `ShipmentId`, `OrganizationId`, `OfferId`, `PointName`, `TrackingNumber` | Gotowe | |
| `ExtensibleEnum` | Gotowe | Service, ShipmentStatus, … |
| Coverage 3/37, OAS org paths | Gotowe | Dopisać 3 shipment paths; sync lock `implementedCount=6` |
| `contract-check` (schemas + `$ref`) | Gotowe | Schemy tylko pod `components.schemas` |

**Nie zaczynać 06**, dopóki: `composer quality` + `composer phpstan:max` zielone.

## Kolejność wykonania (obowiązkowa)

1. Enums (`Service`, `ShipmentStatus`, `SendingMethod`, `ParcelTemplate`, `OfferStatus`, `TransactionStatus`) — [02-models](02-models.md)  
2. Nested response models + `Shipment` — [02-models](02-models.md)  
3. Request DTO (`ParcelInput`, `CreateShipmentRequest`, `ShipmentListOptions`) — [03-request](03-request.md)  
4. `ShipmentResponseHydrator` — [04-resource](04-resource.md)  
5. `ShipmentsResource` + `ShipXClient::shipments()` — [04-resource](04-resource.md)  
6. Fixtures + Unit tests — [06-tests-fixtures](06-tests-fixtures.md)  
7. OpenAPI + contract coverage/lock — [05-openapi-contract](05-openapi-contract.md)  
8. README + `examples/create-locker-shipment.php` — [06-tests-fixtures](06-tests-fixtures.md)  
9. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- Działający simplified create/get/list  
- Modele + hydracja nested (Offer/Transaction bez crashy)  
- OAS 3 paths Shipments  
- Coverage 6/37  
- Async disclaimer w README + example env-based  
- Quality + phpstan:max zielone  

## Handoff → faza 07

- `ShipmentId` z create + `get()` działają  
- Flow aplikacji: create → (poll/webhook do `confirmed`) → labels  
- Coverage po labels → 9/37  
- Runtime: binary success path (etykiety) — poza 06  

→ [phase-07-labels.md](../phase-07-labels.md)

## Szacunek

- Modele + request + hydrator: **1–1,5 dnia**  
- Resource + testy + OAS + docs: **+1 dzień** → **~2–2,5 dnia** łącznie  
