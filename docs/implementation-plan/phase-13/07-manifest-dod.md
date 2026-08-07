# Faza 13 — Manifest i Definition of Done

## 1. Manifest plików

```
docs/knowledge-base/16-mpk-reports.md
docs/knowledge-base/sources.md
docs/knowledge-base/README.md

src/Model/Mpk/Mpk.php
src/Model/Report/DownloadedReport.php
src/Model/Report/CodReportFormat.php
src/Request/MpkWriteRequest.php
src/Request/MpkListOptions.php
src/Request/CodReportOptions.php
src/Internal/MpkResponseHydrator.php
src/Serialization/BinaryResponseDecoder.php   # + decodeBinary
src/Resource/MpksResource.php
src/Resource/ReportsResource.php
src/ShipXClient.php                           # + mpks(), reports()

tests/Unit/Resource/MpksResourceTest.php
tests/Unit/Resource/ReportsResourceTest.php
tests/Unit/Serialization/BinaryResponseDecoderTest.php  # extend
tests/Fixture/Mpk/...
tests/Fixture/Report/cod_sample.csv
tests/Contract/ContractArtifactsTest.php      # 37; FORMAL 1..36

examples/list-mpks.php
examples/download-cod-report.php
openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/formal-decisions.json      # FORMAL-033…036
resources/contract/contract-lock.json
README.md
CHANGELOG.md
```

## 2. Czego świadomie NIE robić

1. DELETE MPK  
2. Parser CSV → wiersze DTO  
3. Auto-create MPK przy shipment  
4. Zmiana `operationsCount`  
5. Reuse `DownloadedLabel` jako typ COD  
6. Breaking change Labels `decode()` signature  
7. Retry / polling / webhook server  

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

- [ ] MpksResource list/create/get/update  
- [ ] ReportsResource::cod (binary `DownloadedReport`)  
- [ ] `BinaryResponseDecoder::decodeBinary` (Labels bez regresji)  
- [ ] OpenAPI 5 paths; coverage `implementedCount=37`  
- [ ] FORMAL-033…036; lock sha; ops=37  
- [ ] KB `16-mpk-reports.md` + sources + README  
- [ ] Examples list-mpks + download-cod-report  
- [ ] Brak DELETE / CSV row parser  
- [ ] `quality` + `phpstan:max` zielone  

## 4. Kryteria odbioru (review)

1. Czy create shipment z `mpk: "Marketing"` jest jasno = `Mpk.name` (nie id)?  
2. Czy COD nie używa `DownloadedLabel` / `LabelFormat`?  
3. Czy trzy query COD są required lokalnie?  
4. Czy inventory jest **37/37** `implemented`?  

## 5. Handoff — koniec planu domenowego

- Inwentarz zamknięty  
- Dalsze: utrzymanie OAS, semver 1.0, nowe ops InPost → nowa faza po aktualizacji inwentarza  
- Tag release: maintainer (np. `v0.2.0` po 13 albo włączenie w `v0.1.0` jeśli jeszcze nie tagowano)

← [phase-12-webhooks-hardening.md](../phase-12-webhooks-hardening.md)

## Szacunek

~**1,5–2 dni** end-to-end.
