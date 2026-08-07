# Faza 07 — Overview

## Cel

Pierwszy **non-JSON success path** w runtime: pobieranie etykiet jako odpowiedzi binarnych (PDF / ZPL / EPL / ZIP) — single + bulk (GET i POST).

- **Bez** zapisu na dysk w `src/`
- **Bez** `createAndDownload` / wait na `confirmed`
- **Bez** printouts dispatch orders (faza 11) — ale `BinaryResponseDecoder` ma być reusable

| Method | Path | operationId | Public method |
|---|---|---|---|
| `GET` | `/v1/shipments/{shipment_id}/label` | `getShipmentLabelV1` | `LabelsResource::download()` |
| `GET` | `/v1/organizations/{organization_id}/shipments/labels` | `getOrganizationShipmentLabelsV1` | `LabelsResource::downloadMany(…, Get)` |
| `POST` | `/v1/organizations/{organization_id}/shipments/labels` | `createOrganizationShipmentLabelsV1` | `LabelsResource::downloadMany(…, Post)` |

Coverage po fazie: **9/37** (6 + 3 labels).

## Stan wejściowy (po fazie 06 + hotfix RequestValidator)

| Element | Stan | Uwaga dla 07 |
|---|---|---|
| `ShipmentsResource` create/get/list | Gotowe | Label wymaga `confirmed` po stronie app; SDK nie sprawdza statusu |
| `ShipmentId`, `OrganizationId` | Gotowe | |
| `RequestExecutor::execute` / `executeJson` / `executeDto` | Gotowe | Accept nadpisywalny (`*/*`); default nadal JSON |
| `ApiExceptionFactory` + `InvalidActionException` | Gotowe | `invalid_action` już mapowane |
| `RequestValidator` | Gotowe | `itemLimit(100)`, `nonEmptyList` na bulk ids |
| `FakeHttpClient` | Gotowe | Assert URI + Accept + body |
| Coverage 6/37, OAS shipments | Gotowe | +3 label paths; lock `implementedCount=9` |
| Schemy tylko pod `components.schemas` | Gotowe | Nie psuć wcięcia |

**Nie zaczynać 07**, dopóki: `composer quality` + `composer phpstan:max` zielone.

## Kolejność wykonania (obowiązkowa)

1. Modele / enumy label — [02-models](02-models.md)  
2. Options + bulk request DTO — [03-request](03-request.md)  
3. `QueryString` + `BinaryResponseDecoder` (+ Content-Disposition) — [04-resource](04-resource.md)  
4. `LabelsResource` + `ShipXClient::labels()` — [04-resource](04-resource.md)  
5. Fixtures binary + Unit tests — [06-tests-fixtures](06-tests-fixtures.md)  
6. OpenAPI + coverage/lock + formal-decisions — [05-openapi-contract](05-openapi-contract.md)  
7. README + `examples/download-label.php` — [06-tests-fixtures](06-tests-fixtures.md)  
8. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- `download` / `downloadMany` (GET+POST)  
- Binary 2xx ≠ JSON decoder; 4xx JSON → typed ApiException  
- OAS 3 paths Labels (binary content)  
- Coverage 9/37  
- README: format/type tabela + zapis po stronie app  
- Quality + phpstan:max zielone  

## Handoff → faza 08

- Binary path ustalony (reuse w 11 printouts)  
- Następne: public tracking / statuses / services (`createPublic`, no Bearer)  
- Labels nie blokują tracking  
- Coverage po 08 → 13/37  

→ [phase-08-tracking-statuses.md](../phase-08-tracking-statuses.md)

## Szacunek

- Binary decoder + QueryString + resource: **~1 dzień**  
- + OAS/coverage/docs/tests: **~1,5 dnia** łącznie  
