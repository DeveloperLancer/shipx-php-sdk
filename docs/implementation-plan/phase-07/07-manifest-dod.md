# Faza 07 — Manifest i Definition of Done

## 1. Manifest plików (utworzyć / zaktualizować)

```
src/Model/Label/LabelFormat.php
src/Model/Label/LabelType.php
src/Model/Label/LabelPayloadKind.php
src/Model/Label/LabelBulkMethod.php
src/Model/Label/DownloadedLabel.php

src/Request/LabelDownloadOptions.php
src/Request/LabelBulkDownloadRequest.php

src/Internal/QueryString.php
src/Internal/ContentDispositionParser.php   # lub prywatne w BinaryResponseDecoder
src/Serialization/BinaryResponseDecoder.php
src/Http/RequestExecutor.php                # QueryString zamiast http_build_query
src/Resource/LabelsResource.php
src/ShipXClient.php                         # + labels()

tests/Unit/Resource/LabelsResourceTest.php
tests/Unit/Serialization/BinaryResponseDecoderTest.php
tests/Unit/Internal/QueryStringTest.php
tests/Unit/Model/Label/LabelFormatTest.php
tests/Fixture/Label/sample.pdf
tests/Fixture/Label/sample.zpl.txt
tests/Fixture/Error/label_generation_failed.json   # jeśli brak
tests/Contract/ContractArtifactsTest.php           # implementedCount 9

openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/formal-decisions.json
resources/contract/contract-lock.json
README.md
examples/download-label.php
docs/knowledge-base/12-sdk-design-notes.md          # LabelsResource już wspomniany — ewentualnie BinaryResponseDecoder
```

## 2. Czego świadomie NIE robić

1. `file_put_contents` / storage helpers w `src/`  
2. `createAndDownloadLabel` / sleep / poll do `confirmed`  
3. Print daemon / CUPS  
4. Walidacja limitów znaków FAQ na etykiecie  
5. Lokalne sprawdzanie statusu shipment przed label  
6. Dispatch order printouts (faza 11)  
7. Osobne exception classes dla `label_generation_failed` / `label_template_not_found`  
8. Zmiana `operationsCount` (nadal 37)  
9. Wymuszanie `type=normal` gdy null  
10. Native PHP `enum` (D161) — bez globalnej decyzji  
11. Refaktor faz 01–06 poza QueryString w Executor + Client wiring  

## 3. Definition of Done

```bash
composer validate-project
composer contract-check
composer cs-check
composer phpstan
composer phpstan:max
composer test
composer docs-check
composer quality
```

Checklist:

- [ ] `download` + `downloadMany` (GET i POST)  
- [ ] Binary 2xx ≠ JSON decoder; 4xx → ApiException (`invalid_action` typed)  
- [ ] format wire = lowercase; type optional omit  
- [ ] max 100 lokalnie; 0 HTTP przy violate  
- [ ] QueryString: `shipment_ids[]=` (nie `[0]=`)  
- [ ] OpenAPI binary content; coverage `implementedCount=9`; 3× `sdkStatus=implemented`  
- [ ] formal-decisions FORMAL-011+; lock sha; `operationsCount=37`  
- [ ] `ShipXClient::labels()`; README + example  
- [ ] Brak createAndDownload / storage w `src/`  

## 4. Kryteria odbioru (review)

1. Czy faza 11 printouts może użyć `BinaryResponseDecoder` bez refaktoru nazwy?  
2. Czy bulk GET encoding ids jest zgodny z docs (`[]`) i test to łapie?  
3. Czy aplikacja wie z README, że label przed `confirmed` = `invalid_action`?  
4. Czy Accept `*/*` nie psuje JSON error parsing na 4xx?  

## 5. Handoff → faza 08

- Binary path gotowy  
- Coverage 9/37  
- Następne: tracking / statuses / services + `createPublic()`  

→ [phase-08-tracking-statuses.md](../phase-08-tracking-statuses.md)

## Szacunek

~**1,5 dnia** end-to-end (decoder + QueryString + resource + OAS/docs).
