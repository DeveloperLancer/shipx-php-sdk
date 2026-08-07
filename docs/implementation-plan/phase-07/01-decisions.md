# Faza 07 — Decyzje i ryzyka

## Ryzyka

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| Case `Pdf` vs `pdf` w query | 400 / niesne etykiety | **D140**: wire = **lowercase**; PHP API `LabelFormat::pdf()` / named ctor |
| Default `type` wysłany zawsze | Inny layout niż API default | **D141**: `null` → **nie wysyłaj** `type` |
| Success body przez `JsonResponseDecoder` | Crash / garbage | **D144**: osobny `BinaryResponseDecoder` |
| `http_build_query` → `shipment_ids[0]=` | Docs pokazują `shipment_ids[]=` | **D145**: `Internal\QueryString` + Executor używa go |
| Bool `usePost` | Nieczytelne API | **D143**: `LabelBulkMethod::Get\|Post` |
| Labels na `ShipmentsResource` | Mieszanie domen | **D151**: osobny `LabelsResource` |
| Compose create+label | Łamie no-poll | **D154**: zakaz |
| Limit znaków na etykiecie | Scope creep | **D160**: tylko docs; **nie** egzekwować lokalnie |
| `lock.implementedCount` ≠ coverage | Fail gate | Oba = **9** w tym samym kroku |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D140 | `format` wire | **lowercase**: `pdf` / `zpl` / `epl`. PHP: zamknięty typ `LabelFormat` z `toWire(): string` + `fromWire()` case-insensitive. **Nie** ExtensibleEnum (request nie akceptuje unknown format lokalnie — API i tak odrzuci; fail-fast `InvalidRequestException` na pusty/unknown). |
| D141 | Default `type` | `null` → pomiń query/body `type`; API stosuje swój default (docs: normal / kurier A6) |
| D142 | Model wyniku | `DownloadedLabel`: `string $content`, `string $contentType`, `LabelFormat $format`, `?LabelType $type`, `LabelPayloadKind $kind`, `?string $filename` |
| D143 | Bulk API | `downloadMany(..., LabelBulkMethod $method = Get)` — **nie** ukryty bool |
| D144 | Binary decode | `Serialization\BinaryResponseDecoder::decode(ResponseInterface, operationId, LabelFormat $requestedFormat, ?LabelType $type): DownloadedLabel` |
| D145 | Query ids | **Potwierdzone**: stock `http_build_query` daje `shipment_ids[0]=…`. Wprowadzić `Internal\QueryString::build()` → `shipment_ids[]=1&shipment_ids[]=2` (RFC3986 encode). **Executor** przełącza się na `QueryString` (wpływa na wszystkie list query — dziś brak konfliktów). |
| D146 | Max bulk | **1..100** ids; pusta / `>100` / nie-lista → `InvalidRequestException` **przed** HTTP (`RequestValidator::nonEmptyList` + `itemLimit(..., 100)`) |
| D147 | Accept | `Accept: */*` na label requests (nadpisuje default JSON z Executor) |
| D148 | Error path | Status ≥400: JSON problem → `ApiExceptionFactory` (jak dziś). Body nie-JSON → factory i tak daje `ApiException` z excerpt (już wspierane). **Nie** buduj `DownloadedLabel` z 4xx. |
| D149 | Payload kind | Content-Type + magic: `%PDF` → Pdf; `PK\x03\x04` → Zip; ZPL/EPL → kind wg requested `format` gdy CT słabe (`octet-stream` / `text/plain`) |
| D150 | Content-Disposition | Best-effort `filename=` / `filename*=`; brak → `null` |
| D151 | Resource | Osobny `LabelsResource`; **nie** metody na `ShipmentsResource` |
| D152 | Coverage | `implementedCount = 9` |
| D153 | operationsCount | Nadal **37** |
| D154 | Brak compose | Żadnego `createAndDownloadLabel` / wait+label w `src/` |
| D155 | Storage | Zero `file_put_contents` w `src/`; tylko example/README |
| D156 | formal-decisions | Dopisać FORMAL-011… (format lowercase, binary path, max 100, no disk write) |
| D157 | Printouts DO | **Nie** w 07 (faza 11); decoder reusable (nazwa `BinaryResponseDecoder`, wynik domain-specific `DownloadedLabel`) |
| D158 | Coverage method names | Dwa wpisy bulk: `LabelsResource::downloadMany(LabelBulkMethod::Get)` oraz `…::Post` (unikalne stringi; jedna implementacja PHP) |
| D159 | Walidacja lokalna | Tylko: format known, ids 1..100 list of `ShipmentId`, options. **Bez** sprawdzania statusu shipment. **Bez** regex limitów znaków etykiety |
| D160 | EPL vs EPL2 | Tylko dokumentacja (README/OAS); **bez** osobnego enum case |
| D161 | PHP `enum` | W 07 **nie** wprowadzać native `enum` — `final class` + named ctors (jak reszta SDK). Native enum dopiero świadomie w późniejszej fazie jeśli zespół zdecyduje globalnie |

## Poza scope (świadomie)

- Zapis do dysku / S3 w bibliotece  
- Polling do `confirmed`  
- Print daemon / CUPS  
- Dispatch order printouts  
- Walidacja limitów znaków FAQ  
- Wymuszanie `type=normal` gdy null  
