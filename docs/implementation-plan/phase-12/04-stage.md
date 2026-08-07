# Faza 12 — Stage / sandbox smoke

## 1. Cel

Opcjonalne smoke przeciw prawdziwemu API (sandbox/stage) — **wyłączone** z domyślnego `composer test` / `quality`.

Skrypt już istnieje: `composer test-stage` → `phpunit --group stage`.

## 2. Struktura

```
tests/Stage/
  OrganizationsStageTest.php
  PointsStageTest.php
  TrackingSandboxLimitationStageTest.php
  ShipmentWriteStageTest.php    # wymaga SHIPX_STAGE_WRITES=1
```

Każda klasa / metoda: `#[Group('stage')]` (PHPUnit 10 attributes) **lub** `@group stage` — spójnie z resztą repo.

## 3. Env

| Zmienna | Rola |
|---|---|
| `SHIPX_TOKEN` | Bearer; brak → `markTestSkipped` |
| `SHIPX_ORG_ID` | Organization id; brak → skip |
| `SHIPX_BASE_URI` / Environment | Prefer sandbox PL lub stage IT z KB; default w teście = `Environment::sandbox()` (lub istniejący enum) — **udokumentuj** w `tools/stage/README.md` |
| `SHIPX_STAGE_WRITES` | `1` = pozwól create/cancel; inaczej skip write test |

Zero credentials w repo. Fixtures stage = brak.

## 4. Zakres smoke

### Read-only (default)

1. `organizations()->get($orgId)` i/lub `list()` (jeśli list dostępne)  
2. `points()->list` z małym `per_page` (np. 1–5)  
3. Tracking: sandbox często pusty — **nie** failuj na braku statusów; skip lub assert nie-throw / empty documented  

### Writes (`SHIPX_STAGE_WRITES=1`)

1. Minimal create locker shipment (simplified, mały template)  
2. Best-effort cleanup: `cancel()` jeśli status pozwala (faza 11); ignore `invalid_action`  
3. **Nie** kupuj etykiet / DO / batch w smoke (koszt / side effects)  

Timeout: w stage client użyj wyższego timeout (np. 60–120s) zgodnie z D291 docs — lokalnie w factory testu, **bez** zmiany default SDK.

## 5. Reguły

- `composer test` / `quality` **nie** uruchamia stage (już `--exclude-group stage`)  
- `composer test-stage` tylko group stage  
- `.gitignore`: `var/stage/` (jeśli zapis evidence)  
- Brak commitowania logów z tokenami  

## 6. Docs

`tools/stage/README.md`:

- jak ustawić env  
- różnica sandbox PL vs stage IT (link KB)  
- bezpieczeństwo / redakcja  
- że writes są opt-in  

## 7. Czego nie robić

- Pełny E2E offer→buy→label  
- Polling loops w testach stage  
- Wymaganie stage do zielonego `quality`  
- Geowidget / obce hosty  
