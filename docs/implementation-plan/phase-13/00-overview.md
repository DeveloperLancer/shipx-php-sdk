# Faza 13 — Overview

## Cel

Domknąć ostatnie **5** operacji z inwentarza (`later` → `implemented`):

| Method | Path | operationId | Public method |
|---|---|---|---|
| `GET` | `/v1/organizations/{organization_id}/mpks` | `getOrganizationMpksV1` | `MpksResource::list()` |
| `POST` | `/v1/organizations/{organization_id}/mpks` | `createOrganizationMpkV1` | `MpksResource::create()` |
| `GET` | `/v1/mpks/{mpk_id}` | `getMpkByIdV1` | `MpksResource::get()` |
| `PUT` | `/v1/mpks/{mpk_id}` | `updateMpkV1` | `MpksResource::update()` |
| `GET` | `/v1/organizations/{organization_id}/reports/cod` | `getOrganizationCodReportV1` | `ReportsResource::cod()` |

- **MPK** = słownik „miejsc powstania kosztów” (dział / centrum kosztów).  
- **COD report** = raport pobrań (binary, typowo CSV) — rozliczenia.  

Coverage po fazie: **37/37** (32 + 5). `operationsCount` nadal **37**.

## Stan wejściowy (po fazie 12)

| Element | Stan | Uwaga dla 13 |
|---|---|---|
| Coverage **32/37** | Gotowe | 5× `planned` / `later` → `implemented` |
| `MpkId` VO | Gotowe (faza 04) | Path param get/update |
| `CreateShipmentRequest::$mpk` | `?string` | **Nazwa** MPK, nie id (D303) — bez zmiany kontraktu |
| `Page` / `PageResult` | Gotowe | List MPK |
| `BinaryResponseDecoder` | Label-centric (`DownloadedLabel` + `LabelFormat`) | **D301**: dodać ścieżkę raw → `DownloadedReport` |
| `ContentDispositionParser` | Gotowe | Filename COD |
| FORMAL **1..32** | Gotowe | +FORMAL-033…036 |
| KB MPK/COD | Cienka | **Must**: `16-mpk-reports.md` w tej fazie |

**Nie zaczynać 13**, dopóki: `composer quality` + `composer phpstan:max` zielone (po fazie 12).

## Kolejność wykonania (obowiązkowa)

1. KB `16-mpk-reports.md` + `sources.md` (COD URL) — [06-tests-docs](06-tests-docs.md)  
2. Modele `Mpk` / `DownloadedReport` / format — [02-models](02-models.md)  
3. Request DTOs — [03-request](03-request.md)  
4. Hydrator + `MpksResource` + `ReportsResource` + Client — [04-resource](04-resource.md)  
5. Fixtures + Unit — [06-tests-docs](06-tests-docs.md)  
6. OpenAPI + coverage/lock/formal — [05-openapi-contract](05-openapi-contract.md)  
7. README + examples + CHANGELOG note — [06-tests-docs](06-tests-docs.md)  
8. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- `MpksResource` list/create/get/update  
- `ReportsResource::cod` (binary)  
- OAS 5 paths  
- Coverage **37/37**  
- KB `16-mpk-reports.md`  
- README: MPK name na shipment; COD download  
- `quality` + `phpstan:max` zielone  

## Handoff — koniec planu domenowego

- Inwentarz 37 ops w pełni `implemented`  
- Brak fazy 14 w planie — nowe endpointy InPost → najpierw inwentarz, potem nowa faza  
- Utrzymanie: OAS przy zmianach InPost; semver `1.0`; Retry = osobna decyzja (poza planem)

← [phase-12-webhooks-hardening.md](../phase-12-webhooks-hardening.md) · koniec planu domenowego (brak fazy 14)

## Szacunek

- MPK CRUD + testy: **½–1 dzień**  
- COD binary + options + decoder extend: **½ dnia**  
- KB / OAS / coverage / README: **½ dnia**  
- Łącznie: **~1,5–2 dni**  

Nie wciągać DELETE MPK ani parsera CSV do wierszy DTO.
