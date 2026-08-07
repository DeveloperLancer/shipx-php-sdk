# Faza 13 — Testy, KB, docs, examples

## 1. Knowledge-base (krok 1 przed kodem resource)

### `docs/knowledge-base/16-mpk-reports.md`

- Czym jest MPK; unique name; historical immutability  
- Endpointy CRUD (bez DELETE)  
- Powiązanie: shipment `mpk` = **name**  
- COD report: path, required query, binary, brak parsera w SDK  
- Linki Confluence (MPK pageId `18153488`; COD — uzupełnij URL gdy potwierdzony)

### Sync

- `docs/knowledge-base/README.md` — pozycja 16  
- `docs/knowledge-base/sources.md` — COD URL  
- `15-endpoints-inventory.md` — status later→implemented note opcjonalnie po impl  

## 2. Fixtures

```
tests/Fixture/Mpk/list.json
tests/Fixture/Mpk/get.json
tests/Fixture/Mpk/create_response.json
tests/Fixture/Mpk/update_response.json
tests/Fixture/Report/cod_sample.csv          # minimal bytes
tests/Fixture/Error/...                     # opcjonalnie validation_failed unique name
```

## 3. Unit tests

```
tests/Unit/Resource/MpksResourceTest.php
tests/Unit/Resource/ReportsResourceTest.php
tests/Unit/Request/MpkWriteRequestTest.php      # opcjonalnie length >255
tests/Unit/Serialization/BinaryResponseDecoderTest.php  # + decodeBinary
```

Minimum:

1. list → PageResult + Bearer + page query  
2. create → POST body name+description; 201/200  
3. get/update path z `MpkId`  
4. name >255 → `InvalidRequestException`  
5. COD → Accept `*/*`; query trzech parametrów; binary body → `DownloadedReport`  
6. COD 400 JSON → ApiException  
7. `createPublic()->mpks()` / `reports()` throws `ConfigurationException`  

Stage smoke: **poza DoD**.

## 4. README

- Usuń „later / Not in 0.1” dla MPK+COD (po 13 = pełne 37)  
- Sekcja MPK: create dictionary → użyj **name** w shipment  
- Sekcja Reports: `reports()->cod(...)` → zapisz `$report->content`  
- Status: Phase 13 — inventory complete (37/37)  

## 5. Examples

```
examples/list-mpks.php
examples/download-cod-report.php
```

Env-only; bez sekretów. COD example: ustaw daty + format csv.

## 6. CHANGELOG

Dopisz pod Unreleased / kolejny wpis:

- MPK CRUD + COD report binary  
- Inventory coverage 37/37  
