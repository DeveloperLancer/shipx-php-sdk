# Faza 01 — Szkielet projektu i toolchain

## Cel

Postawić **instalowalny szkielet biblioteki Composer** (bez logiki ShipX): metadane pakietu, katalogi, toolchain jakości i skrypty — w stylu [von-halsky-php-sdk](https://github.com/DeveloperLancer/von-halsky-php-sdk).

Po tej fazie `composer install` + `composer quality` muszą przechodzić lokalnie. Kod domenowy / HTTP client / OpenAPI = fazy 02–03.

---

## Analiza (co było słabe w poprzedniej wersji)

| Problem | Skutek | Poprawka w tej wersji |
|---|---|---|
| Otwarte decyzje (nazwa pakietu, lock, contract-check, empty PHPUnit) | Implementacja się blokuje na „przemyśleć” | Sekcja **Decyzje zamknięte** — zero TBD blokujących |
| Runtime HTTP deps wymieszane z „brak logiki” | Niejasne, czy instalować Symfony już teraz | **Tak** deklarujemy w `require` (jak VH); użycie w kodzie = faza 02 |
| `contract-check` / `docs-check` w `quality` bez plików | `quality` pada Day-1 | Faza 01: `quality` **bez** contract; docs-check = minimalny stub OK |
| Brak listy konkretnych plików | Trudno zamknąć DoD | **Manifest plików** (create / skip) |
| PHPStan paths na nieistniejących katalogach | Błąd analizy | Katalogi + smoke test; `examples/` **nie** w phpstan aż powstanie |
| `archive.exclude` nieprecyzyjne | Ryzyko wrzucenia docs planu / tools do dist | Jawna lista exclude (z `openapi/` **w** dystrybucji) |
| Brak kolejności prac | Łatwo zrobić CS przed composer.json | **Kolejność wykonania** (poniżej) |
| README vs istniejący LICENSE | Spójność MIT / DevLancer | LICENSE już MIT © 2026 DevLancer — tylko spiąć z composer |

---

## Decyzje zamknięte (faza 01)

| # | Decyzja | Wartość |
|---|---|---|
| D1 | Package name | `dev-lancer/shipx-php-sdk` |
| D2 | Namespace | `DevLancer\ShipX\` → `src/` |
| D3 | Tests namespace | `DevLancer\ShipX\Tests\` → `tests/` |
| D4 | License | `MIT` (plik `LICENSE` już w repo) |
| D5 | `composer.lock` | **Commitować** (jak VH) |
| D6 | `config.platform.php` | `8.1.33` (jak VH; bump tylko świadomie) |
| D7 | PHPUnit przy 0 testach domenowych | Dodać `tests/Unit/AutoloadSmokeTest.php` (nie polegać na empty suite) |
| D8 | `contract-check` | **Nie** w `quality` w fazie 01; skrypt i tools = faza 03 |
| D9 | `docs-check` | Minimalny stub `tools/quality/check-documentation.php` → exit 0 + komunikat „skeleton”; pełna logika = faza 12 |
| D10 | `docs-build` / `phpdoc.dist.xml` | Stub konfiguracji w 01 (jak VH plik); build może być no-op lub minimalny — nie blokuje DoD jeśli `docs-check` stub przechodzi |
| D11 | `openapi/` w archiwum Composer | **Tak** (deliverable) — nie exclude |
| D12 | `docs/`, `tools/`, `tests/` w archiwum | **Exclude** (maintainers-only) |
| D13 | `.github/` | Nie tworzyć w fazie 01 |
| D14 | Runtime deps HTTP | Już w `require` w fazie 01; zero użycia w `src/` |
| D15 | Homepage / support URLs | Placeholder pod przyszłe GitHub `DeveloperLancer/shipx-php-sdk` (można bez homepage jeśli repo jeszcze nie istnieje — wtedy pominąć lub TODO w README, nie blokować) |

---

## Wejście

- Repo z `LICENSE` (MIT) + `docs/knowledge-base/` + `docs/implementation-plan/`
- Wzorzec VH: `composer.json` scripts, phpstan, phpunit, cs-fixer, editorconfig, gitattributes, gitignore
- Brak wymogu tokena ShipX

## Wyjście

- `composer.json` + `composer.lock`
- Działające: `validate-project`, `test`, `phpstan`, `phpstan:max`, `cs-check`, `docs-check`, `quality`
- Struktura katalogów pod fazy 02–12
- README status: „Phase 01 skeleton”

---

## Kolejność wykonania (obowiązkowa)

1. `.gitignore`, `.editorconfig`, `.gitattributes`
2. `composer.json` (bez lock) → `composer update` → commit lock
3. Katalogi + placeholdery (README stuby, `.gitkeep` gdzie trzeba)
4. `tools/quality/check-documentation.php` (stub)
5. `phpstan.neon.dist`, `phpstan-max.neon.dist`, `phpunit.xml.dist`, `.php-cs-fixer.dist.php`, opcjonalnie `phpdoc.dist.xml`
6. `tests/Unit/AutoloadSmokeTest.php`
7. README pakietu
8. Uruchomić bramkę DoD (sekcja na dole)
9. Dopiero potem faza 02

---

## 1. Identyfikacja pakietu (`composer.json`)

1.1. `name`: `dev-lancer/shipx-php-sdk`  
1.2. `description`: np. `Independent PHP SDK for the InPost ShipX API`  
1.3. `type`: `library`  
1.4. `license`: `MIT`  
1.5. `keywords`: `api`, `inpost`, `sdk`, `shipx`  
1.6. `support.source` / `support.issues` — URL GitHub gdy repo istnieje; inaczej pominąć keys  
1.7. Autoload PSR-4 produkcyjny i dev (D2/D3)  
1.8. `config`: `sort-packages`, `preferred-install: dist`, `platform.php: 8.1.33`, `allow-plugins: {}`  
1.9. `archive.exclude` — dokładna lista w §7  
1.10. `suggest`: `guzzlehttp/guzzle` → tekst jak VH (factory w fazie 02)  
1.11. Nie dodawać `extra` Laravel provider itd.

## 2. Zależności runtime (`require`)

Deklaracja **teraz**, użycie w kodzie **faza 02**:

2.1. `php: ^8.1`  
2.2. `ext-json: *`  
2.3. `nyholm/psr7: ^1.8`  
2.4. `psr/http-client: ^1.0`  
2.5. `psr/http-factory: ^1.0`  
2.6. `psr/http-message: ^1.1 \|\| ^2.0`  
2.7. `symfony/http-client: ^6.4 \|\| ^7.4 \|\| ^8.1`  
2.8. **Nie** dodawać Guzzle do require (tylko suggest)

## 3. Zależności deweloperskie (`require-dev`)

3.1. `phpunit/phpunit: ^10.5`  
3.2. `phpstan/phpstan: ^2.2` (pin jak VH po `composer update`)  
3.3. `phpstan/phpstan-phpunit` + `phpstan/phpstan-strict-rules` (major ^2)  
3.4. `friendsofphp/php-cs-fixer: ^3.95`  
3.5. `phpdocumentor/phpdocumentor: ^3.10` — pod przyszły `docs-build`; faza 01 nie wymaga udanego pełnego builda HTML  
3.6. Zakaz: Laravel, Symfony Framework, HTTP foundation jako deps SDK

## 4. Manifest katalogów i plików

### 4.1. Utworzyć katalogi

```
src/                          # puste w 01 — bez klas PHP (D14)
tests/Unit/
tests/Contract/               # .gitkeep
tests/Stage/                  # .gitkeep
tests/Support/                # .gitkeep
tests/Fixture/                # .gitkeep
tools/quality/
tools/contract/               # .gitkeep + krótki README „faza 03”
resources/contract/           # README-stub „faza 03”
openapi/                      # README-stub „speka w fazie 03”
examples/                     # .gitkeep (phpstan NIE obejmuje jeszcze)
build/                        # tylko gitignore
var/                          # tylko gitignore
docs/knowledge-base/          # już jest
docs/implementation-plan/     # już jest
```

### 4.2. Pliki do utworzenia w fazie 01

| Plik | Uwagi |
|---|---|
| `composer.json` | §1–3, §6, §7 |
| `composer.lock` | po `composer update` |
| `.gitignore` | §5 |
| `.editorconfig` | jak VH |
| `.gitattributes` | export-ignore + eol=lf |
| `.php-cs-fixer.dist.php` | PER-CS2.0; finder: `src`, `tests`, `tools` |
| `phpstan.neon.dist` | level 7; paths: `src`, `tests`, `tools` |
| `phpstan-max.neon.dist` | includes + level 9 |
| `phpunit.xml.dist` | suites unit/contract/stage; exclude group stage |
| `phpdoc.dist.xml` | minimalny stub (src → build/docs) — może być kopią uproszczoną VH |
| `tools/quality/check-documentation.php` | stub exit 0 |
| `tools/contract/README.md` | „Implemented in phase 03” |
| `resources/contract/README.md` | „Implemented in phase 03” |
| `openapi/README.md` | „OpenAPI added in phase 03; file will be openapi.yaml” |
| `tests/Unit/AutoloadSmokeTest.php` | §8 |
| `README.md` | §9 (nadpisać obecny status) |

### 4.3. Nie tworzyć w fazie 01

- Żadnych klas w `src/`
- `openapi/openapi.yaml`
- `tools/contract/*.php`
- `.github/`
- `CHANGELOG.md` (opcjonalnie odłożyć do 12; wolno dodać pusty Unreleased — nieobowiązkowe)

## 5. `.gitignore` (minimalny zestaw)

```
/.idea/
/build/
/var/
/vendor/
/.php-cs-fixer.cache
/.phpunit.cache
```

Uwagi:

5.1. **Nie** ignorować `composer.lock`.  
5.2. Istniejące `.idea/.gitignore` może zostać; root `.gitignore` i tak kryje `.idea/`.  
5.3. Nie commitować `.env`, tokenów, stage evidence.

## 6. Skrypty Composer (faza 01)

```json
"scripts": {
  "validate-project": [
    "@composer validate --strict",
    "@composer dump-autoload --optimize --strict-psr"
  ],
  "test": "phpunit --exclude-group stage",
  "test-stage": "phpunit --group stage",
  "phpstan": "phpstan analyse --no-progress --memory-limit=1G -c phpstan.neon.dist",
  "phpstan:max": "phpstan analyse --no-progress --memory-limit=1G -c phpstan-max.neon.dist",
  "cs-check": "php-cs-fixer check --diff --using-cache=no",
  "cs-fix": "php-cs-fixer fix",
  "docs-check": "@php tools/quality/check-documentation.php",
  "docs-build": "@php vendor/phpdocumentor/phpdocumentor/bin/phpdoc run -c phpdoc.dist.xml",
  "quality": [
    "@validate-project",
    "@cs-check",
    "@phpstan",
    "@test",
    "@docs-check"
  ]
}
```

6.1. **Brak** `contract-check` w `quality` (D8).  
6.2. `docs-build` **nie** musi być w `quality` (jak VH — u nich też tylko docs-check).  
6.3. Gdy `src/` jest puste, PHPStan i CS Fixer i tak skanują `tests/` + `tools/` — stąd stub + AutoloadSmokeTest są wymagane.  
6.4. Po dodaniu pierwszej klasy w `src/` (faza 02) nic w skryptach nie trzeba zmieniać.

## 7. `archive.exclude` (docelowa lista)

Wzór VH + ShipX-specific:

```
/.github
/.idea
/build
/docs
/examples
/tests
/tools
/var
/vendor
/.editorconfig
/.gitattributes
/.php-cs-fixer.dist.php
/composer.lock
/phpdoc.dist.xml
/phpstan-max.neon.dist
/phpstan.neon.dist
/phpunit.xml.dist
```

7.1. **Nie** exclude `/openapi` — speka ma trafiać do dist.  
7.2. **Nie** exclude `/resources` — po fazie 03 contract metadata jedzie z pakietem (jak intencja VH dla derived data; VH trzyma `resources/contract` w repo i **nie** ma go na liście exclude).  
7.3. `/docs` exclude — knowledge + plan to maintainers docs, nie runtime SDK.

## 8. AutoloadSmokeTest

8.1. Plik: `tests/Unit/AutoloadSmokeTest.php`  
8.2. Namespace: `DevLancer\ShipX\Tests\Unit`  
8.3. Treść: `declare(strict_types=1)`; test że autoload działa — np. `class_exists` nie jest wymagane dla jeszcze nieistniejących klas; wystarczy:

- `testPhpVersionIsAtLeast81`
- `testComposerAutoloadDefinesShipXNamespacePrefix` (odczyt `vendor/composer/autoload_psr4.php` i asercja klucza `DevLancer\\ShipX\\`)

8.4. Bez `@group stage`.  
8.5. Ma przechodzić `composer test` i być widoczny dla PHPStan (phpstan-phpunit).

## 9. README pakietu (wymagane sekcje)

9.1. Tytuł + 1–2 zdania: nieoficjalne SDK ShipX, library not app.  
9.2. Requirements: PHP 8.1+, ext-json, Composer.  
9.3. Status: **Phase 01 — project skeleton** (no API client yet).  
9.4. Linki: `docs/knowledge-base/`, `docs/implementation-plan/`.  
9.5. Dev commands: `composer quality`, `composer test`, `composer phpstan`, `composer cs-fix`.  
9.6. Disclaimer: not affiliated documentation; OpenAPI will be community-maintained (phase 03).  
9.7. License: MIT.  
9.8. **Bez** przykładowego `ShipXClient` code (pojawi się w 02/05).

## 10. Konfiguracje jakości — szczegóły

### 10.1. PHPStan (floor)

- includes: phpstan-phpunit extension+rules, strict-rules  
- `level: 7` — **minimum obowiązkowe** w `composer quality`  
- `paths: [src, tests, tools]`  
- `tmpDir: build/phpstan-cache`  
- `reportUnmatchedIgnoredErrors: true`  
- **Nie** dodawać `examples` dopóki katalog pusty / bez PHP  

### 10.2. PHPStan max (target)

- `includes: [phpstan.neon.dist]` + `level: 9` — **docelowy poziom całego projektu**  
- Skrypt: `composer phpstan:max`  
- DoD fazy 01 i każdej kolejnej: **oba** `phpstan` i `phpstan:max` zielone (nie „opcjonalne”)  
- Nigdy nie obniżać floor poniżej 7; ignore’y PHPStan tylko z uzasadnieniem w PR

### 10.3. PHPUnit

- bootstrap `vendor/autoload.php`  
- cacheDirectory `build/phpunit/cache`  
- `executionOrder="random"`, `failOnRisky`, `failOnWarning`, `beStrictAboutOutputDuringTests`  
- suites: `unit` → `tests/Unit`, `contract` → `tests/Contract`, `stage` → `tests/Stage`  
- groups exclude: `stage`  

### 10.4. CS Fixer

- `@PER-CS2.0`, short array, ordered imports alpha  
- `trailing_comma_in_multiline: false`, `single_line_empty_body: false` (jak VH)  
- finder: `src`, `tests`, `tools`  
- cache: `.php-cs-fixer.cache` (gitignored)

### 10.5. Editorconfig / gitattributes

- Editorconfig: skopiować reguły VH (utf-8, lf, php indent 4, md indent 2)  
- gitattributes: `* text=auto eol=lf` + export-ignore jak archive (bez `/openapi`, bez `/resources`)

## 11. Stub `docs-check`

11.1. `tools/quality/check-documentation.php`:

- `declare(strict_types=1);`
- Sprawdza istnienie `README.md` + `LICENSE` (minimalny sens stubu — nie tylko `exit 0`)
- exit 0 gdy OK; exit 1 gdy brak
- Echo krótkiego statusu na stdout

11.2. To celowo słabe vs faza 12 — ma tylko nie blokować `quality` i dać punkt zaczepienia.

## 12. Czego świadomie NIE robić w fazie 01

12.1. `ShipXClient`, Environment, Auth, Http, Exception  
12.2. OpenAPI YAML / contract JSON / contract PHP tools  
12.3. GitHub Actions / Dependabot  
12.4. Sandbox / tokeny / Stage testy z siecią  
12.5. `waitUntilConfirmed` i jakikolwiek kod domenowy  
12.6. Zmiana LICENSE  
12.7. Usuwanie `docs/knowledge-base` / planu  

---

## Definition of Done (komendy)

Uruchomić z roota repo na PHP ≥ 8.1:

```bash
composer validate --strict
composer install
composer validate-project
composer cs-check
composer phpstan
composer phpstan:max
composer test
composer docs-check
composer quality
```

Checklist:

- [ ] Wszystkie komendy powyżej exit 0
- [ ] Istnieje `composer.lock` i jest trackowany przez git
- [ ] Manifest plików z §4.2 kompletny
- [ ] Brak plików PHP w `src/`
- [ ] Brak `.github/workflows`
- [ ] README zawiera status Phase 01 + linki do docs
- [ ] `archive.exclude` zgodne z §7 (openapi + resources **nie** excluded)
- [ ] `quality` **nie** wywołuje `contract-check`

## Kryteria odbioru (review)

- Czy da się sklonować i bez tokena InPost przejść `composer quality`?
- Czy faza 02 może dodać klasy do `src/` bez ruszania skryptów Composer?
- Czy nie przeciekają maintainers-only ścieżki do przyszłego dist (`docs/`, `tools/`, `tests/` excluded)?

## Handoff → faza 02

Faza 02 zakłada:

- działający autoload `DevLancer\ShipX\`
- FakeHttpClient w `tests/Support` (do dodania w 02)
- pierwsze pliki w `src/Environment`, `src/Auth`, `src/Http`, `src/Exception`, `src/ShipXClient.php`
- bez zmian w kontrakcie OpenAPI (nadal faza 03)

→ [phase-02-core-runtime.md](phase-02-core-runtime.md)

## Szacunek (orientacyjny)

- Czysty szkielet (doświadczony z VH): ~1–2 h  
- Z pinowaniem deps / walką Windows path / PHPUnit config: pół dnia max  

Nie rozciągać fazy 01 na „przy okazji Environment” — to scope creep do 02.
