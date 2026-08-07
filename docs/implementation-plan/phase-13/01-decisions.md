# Faza 13 — Decyzje i ryzyka

> Numeracja **D300+** — unika kolizji z D250–D275 (faza 11) i D280–D299 (faza 12).  
> Mapowanie ze stuba monolitu: D260→D303, D261→D301, D262→D302, … (patrz tabela na dole).

## Ryzyka

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| `DownloadedLabel` wymaga `LabelFormat`/`LabelType` | COD „udaje” etykietę | **D301**: `DownloadedReport` + `BinaryResponseDecoder::decodeBinary` (shared error/filename path) |
| COD query zgadnięte | Drift API | **D307**: locked `start_date`+`end_date`+`format` (wymagane); potwierdź Confluence przy impl |
| `mpk` na shipment = id | Złe create | **D303**: pozostaje **name** (`string`); docs + README |
| DELETE MPK „dla kompletności” | Endpoint nie istnieje | **D302**: brak |
| CSV ORM w SDK | Scope creep | **D316**: tylko bytes; parse = app |
| Cienka KB | Implementacja w ciemno | **D312**: `16-mpk-reports.md` **przed** kodem resource (krok 1) |
| PUT partial | Niespójne z docs | **D313**: pełny replace name+description |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D300 | Scope | 5 ops z inwentarza phase=13 (`later`) |
| D301 | COD binary model | `DownloadedReport` (`content`, `contentType`, `?filename`); **nie** reuse `DownloadedLabel`. Rozszerz `BinaryResponseDecoder` o `decodeBinary(ResponseInterface, string $operationId): DownloadedReport` współdzielący status/error + Content-Disposition (bez `LabelFormat`) |
| D302 | Delete MPK | **Brak** w inwentarzu — nie implementować |
| D303 | Shipment ↔ MPK | `CreateShipmentRequest` / `UpdateShipmentRequest` / `Shipment::$mpk` = **nazwa** (`string`); Resource używa `MpkId` tylko w path get/update |
| D304 | MPK list | `PageResult<Mpk>` + `MpkListOptions` (`Page` + `sort_by` / `sort_order` jeśli docs/list API wspiera; fixture-first — min. page/per_page) |
| D305 | Write body | `MpkWriteRequest`: `name` + `description` **oba wymagane**; name unique w org; max length **255** (lokalna walidacja) |
| D306 | Org scoping | list/create: `OrganizationId` w path; get/update: `MpkId` **bez** org w path |
| D307 | COD query | **Wymagane**: `start_date`, `end_date`, `format` (query). Lokalnie wymagaj wszystkich trzech w `CodReportOptions` |
| D308 | COD dates | Wire jako `Y-m-d` (string z `DateTimeInterface::format('Y-m-d')` lub walidowany string); jeśli Confluence pokaże DateTime z offsetem — dostosuj w impl, nie zgaduj ISO z czasem |
| D309 | COD format | `CodReportFormat` ExtensibleEnum; known MVP: `csv` (dodaj inne tylko z docs). Konstruktor options przyjmuje `CodReportFormat` |
| D310 | Coverage | `implementedCount = 37` (32 + 5); `operationsCount = 37` |
| D311 | operations.json | `sdkStatus` → `implemented`; `priority` może zostać `later` (historyczna etykieta) lub bez zmiany semantyki count; `phase` = 13 |
| D312 | Knowledge-base | Must: `docs/knowledge-base/16-mpk-reports.md` + link w README KB + `sources.md` (MPK URL already; dopisz COD page gdy znaleziony) |
| D313 | PUT MPK | Pełny replace (oba pola required) — nie PATCH / OptionalValue |
| D314 | Historical name | PHPDoc: zmiana `name` MPK **nie** zmienia historycznych przypisań na przesyłkach |
| D315 | Auth | Wszystko Bearer / `requireAuthedExecutor`; `createPublic()->mpks()` / `reports()` → `ConfigurationException` |
| D316 | No CSV rows | Zero parsera wierszy COD; aplikacja robi `file_put_contents` / własny CSV reader |
| D317 | formal-decisions | FORMAL-033…036 |
| D318 | Accept COD | `Accept: */*` jak labels |
| D319 | Client API | `ShipXClient::mpks()`, `ShipXClient::reports()` |
| D320 | Stage | Opcjonalny smoke **nie** w DoD; Unit wystarczy |

## Mapowanie stub → plan

| Stub | Plan |
|---|---|
| D260 | D303 |
| D261 | D301 |
| D262 | D302 |
| D263 | D304 |
| D264 | D305 |
| D265 | D306 |
| D266 / D266a | D307–D309 |
| D267 | D310 |
| D268 | D311 |
| D269 | D312 |
| D270 | D313 |
| D271 | D314 |
| (auth / binary / formal / client / stage) | D315–D320 |

## Poza scope (świadomie)

- DELETE MPK  
- Parsowanie CSV COD do DTO wierszy  
- Auto-create MPK przy create shipment  
- Zmiana `operationsCount`  
- IT-only report variants bez docs PL  
- Retry / webhook server / polling  
- Przebudowa Labels API pod wspólny „BinaryPayload” publiczny (wystarczy nowa metoda decode + `DownloadedReport`)  
