# Faza 03 — OpenAPI `dev` i infrastruktura kontraktu

## Cel

Ustawić **kontrakt SDK**:

1. własną spekę OpenAPI 3.x (`openapi/openapi.yaml`) — skeleton + wspólne schemas,
2. kanoniczny inwentarz operacji (`resources/contract/operations.json`) z [15-endpoints-inventory](../knowledge-base/15-endpoints-inventory.md),
3. toolchain `tools/contract` + `composer contract-check` w `quality`.

Źródło prawdy behawioralnej InPost = Confluence (nie mamy oficjalnego OAS).  
Nasza OAS = deliverable nieoficjalny, rozwijany wraz z kodem.

---

## Analiza (co było słabe w poprzedniej wersji)

| Problem | Skutek | Poprawka |
|---|---|---|
| Sprzeczność: §4 każe seedować `operations.json` z inwentarza, §5.2 budować go **z** `openapi.yaml` | Jedna komenda nadpisze pełny inwentarz pustym skeletonem | **Model dwuźródłowy** (D51–D53) — locked poniżej |
| „3.0.3 lub 3.1” bez wyboru | Blokada | **OpenAPI 3.0.3** (jak VH, szerszy tooling) |
| Public ops: Tracking/Statuses — brak `services` | Niespójność z fazą 08 / inwentarzem | `security: []` także dla `getServicesV1` |
| Spectral/Redocly „opcjonalnie” bez jasnego DoD | Niejasne, czy blokuje | **Nie** wymagane w 03; tylko PHP tools |
| Brak schematu JSON artifacts / listy plików | Trudny DoD | Manifest + schema pól |
| `formal-decisions` bez listy decyzji z faz 01–02 | Uciekną ustalenia | Checklist FORMAL-* do wpisania |
| §10.1 „nie opisuj wszystkich endpointów” vs pełny inwentarz | Chaos | Inwentarz w JSON = tak; pełne pathy OAS = dopiero przy implementacji |
| Brak kolejności / komend DoD | Słabsze niż faza 01–02 | Uzupełnione |

---

## Decyzje zamknięte (faza 03)

| # | Decyzja | Wartość |
|---|---|---|
| D50 | Wersja OpenAPI | **3.0.3** (`openapi: "3.0.3"`) |
| D51 | Kanoniczna lista operacji | `resources/contract/operations.json` — **pełne 37** z inwentarza (seed ręczny w 03) |
| D52 | Zawartość `openapi/openapi.yaml` w fazie 03 | Skeleton: `info`, `servers`, `security`, `components` (errors, params, headers). **Bez** pełnych pathy domenowych (albo max 0 paths) |
| D53 | Relacja OAS ↔ operations | Validator: każda `operationId` w OAS (gdy paths powstaną) **musi** istnieć w `operations.json` z tym samym `method`+`path`. OAS **nie** nadpisuje inwentarza |
| D54 | Tool `build-operation-manifest.php` | W 03: **nie** generuje operations z pustego OAS. Zamiast tego: `validate-contract-data.php` (+ opcjonalnie później `export-openapi-operations.php` do *porównania*). Seed operations = ręczny / skrypt `seed-operations-from-inventory.php` jednorazowy OK |
| D55 | YAML parser | `symfony/yaml` w **require-dev** |
| D56 | Hash / drift | `contract-lock.json` trzyma `openapiSha256` pliku `openapi/openapi.yaml` + `operationsCount` (37) + datę |
| D57 | Coverage na start | `implementation-coverage.json` z `implementedOperations: []` |
| D58 | `contract-check` | Wchodzi do `composer quality` (po fazie 01 był celowo wyłączony) |
| D59 | Node/Spectral/Redocly | **Poza** DoD fazy 03 |
| D60 | Public security | `security: []` na: tracking, tracking service_history, statuses, **services** |
| D61 | Tags OAS (gdy paths) | Organizations, Shipments, Labels, Batches, DispatchOrders, Points, Tracking, Statuses, Services, Mpk, Reports |
| D62 | `info.version` speki | `1.1` (InPost Postman `API ShipX 1.1`; wire = `/v1`) |
| D63 | Generowanie kodu PHP z OAS | **Nie** |
| D64 | Postman InPost w repo | **Nie** commitować jako prawda; link w docs |

---

## Wejście

- Zamknięte fazy 01–02 (`composer quality` bez contract jeszcze OK do momentu tej fazy)
- [15-endpoints-inventory.md](../knowledge-base/15-endpoints-inventory.md) — 37 ops
- [13-openapi.md](../knowledge-base/13-openapi.md)
- Decyzje: D1–D15 (faza 01), D20–D41 (faza 02) → do `formal-decisions.json`

## Wyjście

- `openapi/openapi.yaml` (skeleton walidowalny YAML + minimalny OpenAPI shape)
- `resources/contract/operations.json` z **37** operacjami
- `implementation-coverage.json`, `contract-lock.json`, `formal-decisions.json`, README
- `tools/contract/*` + testy Contract
- `composer contract-check` + `quality` zielone (L7 + L9)

---

## Kolejność wykonania (obowiązkowa)

1. Dodać `symfony/yaml` do require-dev → `composer update`
2. Napisać `openapi/openapi.yaml` (skeleton §2–3)
3. Utworzyć `resources/contract/operations.json` (seed z inwentarza §4)
4. `implementation-coverage.json` (puste implemented)
5. `formal-decisions.json` (§6)
6. `contract-lock.json` (hash OAS + locked counts)
7. Tools: `_bootstrap.php`, `validate-contract-data.php`, `hash-openapi.php` / drift helper
8. README `tools/contract` + `resources/contract`
9. Testy `tests/Contract/*` + fixtures
10. Composer: `contract-check` + dopisać do `quality`
11. README pakietu: sekcja Contract / OpenAPI
12. Bramka DoD

---

## 1. `openapi/openapi.yaml` — skeleton

### 1.1. info

```yaml
openapi: "3.0.3"
info:
  title: ShipX API (unofficial / shipx-php-sdk)
  version: "1.1"
  description: |
    Unofficial OpenAPI description of InPost ShipX (PL) maintained with
    dev-lancer/shipx-php-sdk. Not an official InPost document.
    Behavioral source of truth: InPost Confluence documentation.
```

### 1.2. servers

- `https://sandbox-api-shipx-pl.easypack24.net` — Sandbox PL  
- `https://api-shipx-pl.easypack24.net` — Production PL  

(Bez IT w 03.)

### 1.3. security

- `components.securitySchemes.bearerAuth` — http bearer  
- Global: `security: [{ bearerAuth: [] }]`  
- Public ops dokumentujemy w description skeleton / w formal-decisions; pathy publiczne dodamy w fazie 08 z `security: []`

### 1.4. components (wymagane w 03)

| Schema / component | Zawartość |
|---|---|
| `ShipXError` | `status` (int), `error` (string), `description` (string), `details` (object\|null) |
| `ErrorDetailMap` | `additionalProperties: { type: array, items: { type: string } }` |
| `PaginatedMeta` | `href`, `count`, `page`, `per_page` (+ opcjonalnie `total_pages` dla Points później) |
| Parameters | `Page`, `PerPage`, `OrganizationIdPath`, `AcceptLanguage` |
| Headers | `XRequestId` (request + response) |
| Responses | `BadRequest`, `Forbidden`, `NotFound`, `ServerError` → `$ref: ShipXError` |
| | `ValidationFailed` — 400 + details |

### 1.5. paths

W fazie 03: **`paths: {}`** (pusty obiekt) **albo** całkowity brak key `paths` jeśli tooling wymaga `{}`.

Nie dodawać 37 stub pathy „na zapas” — zaśmiecają spekę bez schemas request/response. Inwentarz żyje w `operations.json`.

### 1.6. Walidacja YAML

- Parse przez Symfony Yaml bez exception  
- Wymagane klucze: `openapi`, `info`, `servers`, `components`  
- `openapi === "3.0.3"`

---

## 2. `operations.json` — kanoniczny inwentarz

### 2.1. Meta

```json
{
  "schemaVersion": 1,
  "source": "docs/knowledge-base/15-endpoints-inventory.md",
  "openApiVersion": "3.0.3",
  "operationsCount": 37,
  "operations": [ /* ... */ ]
}
```

### 2.2. Pole operacji (każdy wpis)

| Pole | Typ | Opis |
|---|---|---|
| `operationId` | string | np. `getOrganizationsV1` |
| `method` | string | `GET`/`POST`/… uppercase |
| `path` | string | `/v1/...` z `{param}` |
| `domain` | string | organizations, shipments, labels, … |
| `tag` | string | jak OAS tag |
| `phase` | int | 5–13 wg inwentarza |
| `priority` | string | `MVP` \| `next` \| `later` |
| `auth` | string | `bearer` \| `public` |
| `deprecated` | bool | default false |
| `verification` | string | `confluence-docs` |
| `sdkStatus` | string | `planned` (start) → później `in-openapi` → `implemented` |

### 2.3. Seed

- Ręcznie przepisać 37 wierszy z inwentarza **albo** jednorazowy skrypt PHP czytający markdown tabel (opcjonalny, nie w `quality`).  
- Po seedzie: `operationsCount` **locked = 37** w `contract-lock.json`.  
- Zmiana liczby = świadomy bump lock + update inwentarza md.

### 2.4. Czego tools NIE robią w 03

- Nie generują `operations.json` z pustego `openapi.yaml`.  
- Nie usuwają operacji `planned` bez path w OAS.

---

## 3. `implementation-coverage.json`

```json
{
  "schemaVersion": 1,
  "operationsCount": 37,
  "implementedCount": 0,
  "implementedOperations": []
}
```

Gdy resource w fazie 05+:

```json
{
  "operationId": "getOrganizationsV1",
  "publicMethod": "OrganizationsResource::list()"
}
```

Validator: każdy `operationId` w coverage ∈ operations; `implementedCount === count(implementedOperations)`.

---

## 4. `contract-lock.json`

```json
{
  "schemaVersion": 1,
  "checkedAt": "YYYY-MM-DD",
  "openApiVersion": "3.0.3",
  "openapiPath": "openapi/openapi.yaml",
  "openapiSha256": "<hex>",
  "operationsCount": 37,
  "implementedCount": 0,
  "redistribution": {
    "fullOpenApiCommitted": true,
    "note": "Unofficial SDK-maintained OpenAPI; not an official InPost spec."
  },
  "sources": [
    {
      "type": "inventory",
      "path": "docs/knowledge-base/15-endpoints-inventory.md"
    },
    {
      "type": "confluence",
      "url": "https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/622754/API+ShipX"
    }
  ]
}
```

`check-drift` / validate: przelicz sha256 `openapi.yaml` → musi równać się lock (po świadomej zmianie OAS zaktualizuj lock w tym samym PR).

---

## 5. `formal-decisions.json`

Wymagane wpisy (status `adopted` / `confirmed`):

| id | Treść (skrót) |
|---|---|
| FORMAL-001 | Package `dev-lancer/shipx-php-sdk`, MIT |
| FORMAL-002 | Nieoficjalne SDK / nie produkt InPost |
| FORMAL-003 | OpenAPI 3.0.3, speka w `openapi/openapi.yaml` commitowana |
| FORMAL-004 | Org scoping MVP = OrganizationId per method (D21) |
| FORMAL-005 | PHPStan floor 7 / target 9 |
| FORMAL-006 | operations.json = kanoniczny inwentarz 37 ops; OAS paths ⊆ inventory |
| FORMAL-007 | Brak generowania kodu PHP z OAS |
| FORMAL-008 | Brak pollingu / webhook server w SDK |
| FORMAL-009 | Public endpoints: tracking, statuses, services (no bearer required) |
| FORMAL-010 | Token = Static Bearer z Parcel Manager |

---

## 6. tools/contract

### 6.1. Pliki

| Plik | Rola |
|---|---|
| `_bootstrap.php` | autoload vendor, helpers path root |
| `validate-contract-data.php` | główny gate (`contract-check`) |
| `hash-openapi.php` | wypisz sha256 OAS (helper) |
| `README.md` | workflow |

Opcjonalnie (nie blokuje DoD): `seed-operations-from-inventory.php`.

### 6.2. `validate-contract-data.php` — reguły (min.)

1. Istnieją: openapi.yaml, operations.json, implementation-coverage.json, contract-lock.json, formal-decisions.json  
2. YAML parse OK; `openapi == 3.0.3`  
3. `operationsCount === 37` i `count(operations) === 37`  
4. Unikalne `operationId`; unikalne pary `method+path`  
5. Każda operacja ma wymagane pola (§2.2)  
6. `phase` ∈ 5..13; `priority` ∈ MVP|next|later; `auth` ∈ bearer|public  
7. Coverage: implemented ⊆ operations; counts zgodne  
8. Lock: sha256 OAS match; operationsCount match  
9. formal-decisions: `schemaVersion` + niepusta lista `decisions` z id  
10. Skan JSON artifacts: brak wzorców tokenów / `Bearer eyJ` / prywatnych kluczy  
11. Exit ≠ 0 przy fail; stdout czytelny

### 6.3. PHPStan

Tools w paths PHPStan (faza 01) — kod tools musi przechodzić L7 i L9.

---

## 7. Composer

```json
"contract-check": "@php tools/contract/validate-contract-data.php resources/contract",
"quality": [
  "@validate-project",
  "@contract-check",
  "@cs-check",
  "@phpstan",
  "@test",
  "@docs-check"
]
```

7.1. `symfony/yaml` w require-dev.  
7.2. README: jak zaktualizować lock po edycji OAS (`php tools/contract/hash-openapi.php` → wklej do lock).

---

## 8. Testy Contract

| Test | Cel |
|---|---|
| `ContractArtifactsTest` | `validate-contract-data.php` exit 0 na prawdziwym `resources/contract` |
| `ContractToolsTest` | na fixture invalid (zła liczba ops / zły hash) → exit ≠ 0 |

Fixtures: `tests/Fixture/Contract/valid-mini/` (opcjonalnie), `invalid-operations-count.json`.

Bez sieci.

---

## 9. Manifest plików (utworzyć / zaktualizować)

```
openapi/openapi.yaml
openapi/README.md                    # krótki: living unofficial spec
resources/contract/README.md
resources/contract/operations.json   # 37 ops
resources/contract/implementation-coverage.json
resources/contract/contract-lock.json
resources/contract/formal-decisions.json
tools/contract/_bootstrap.php
tools/contract/validate-contract-data.php
tools/contract/hash-openapi.php
tools/contract/README.md
tests/Contract/ContractArtifactsTest.php
tests/Contract/ContractToolsTest.php
tests/Fixture/Contract/...
composer.json                        # yaml + contract-check + quality
README.md                            # sekcja OpenAPI/Contract
```

Nie tworzyć: `extract-openapi.php`, `prod-next-diff.json`, pełnych pathy OAS, Postman JSON.

---

## 10. Powiązanie z późniejszymi fazami

| Faza | Obowiązek kontraktu |
|---|---|
| 04 | schemas common w OAS components (Money, Address, …) — bez nowych operationId |
| 05+ | dodać **pathy** do OAS + `sdkStatus: in-openapi` / `implemented` + wpis coverage + bump lock sha |
| 08 | pathy publiczne z `security: []` |
| 12 | webhook schemas (nie path client) |

Reguła PR: zmiana publicznego Resource bez update OAS/coverage/lock = fail review / fail contract gdy da się wykryć.

---

## 11. Czego świadomie NIE robić

11.1. Generowanie SDK z OpenAPI  
11.2. Seed 37 pustych pathy w OAS  
11.3. Nadpisywanie `operations.json` z skeleton OAS  
11.4. Wymaganie Node/Spectral  
11.5. Commit oficjalnej Postman collection jako source of truth  
11.6. Implementacja Organizations (faza 05)  
11.7. Retry / binary labels w spece poza placeholder responses w components (opcjonalny `BinaryLabel` schema OK)

---

## Definition of Done (komendy)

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

- [ ] `openapi/openapi.yaml` — 3.0.3, servers, security, ShipXError, paths puste/`{}`
- [ ] `operations.json` — dokładnie **37** unikalnych operationId z inwentarza
- [ ] coverage puste implemented; lock sha = aktualny OAS
- [ ] formal-decisions zawiera FORMAL-001…010 (lub równoważne)
- [ ] `contract-check` w `quality`
- [ ] Testy Contract: valid pass, invalid fail
- [ ] Brak extract-from-Redoc tools
- [ ] README wspomina unofficial OpenAPI + contract-check

## Kryteria odbioru (review)

- Czy usunięcie jednej operacji z `operations.json` bez zmiany lock/count psuje `contract-check`?
- Czy dodanie path w OAS z nieznanym `operationId` psuje validate (gdy już są paths — reguła gotowa nawet przy `paths: {}`)?
- Czy faza 05 może dodać 3 pathy Organizations bez przebudowy tools?

## Handoff → faza 04

- OAS gotowe na `components.schemas` Money/Address/Peer/Paginated  
- Nadal **bez** nowych operationId  
- operations.json nietknięte (37 planned)

→ [phase-04-shared-models.md](phase-04-shared-models.md)

## Szacunek

- Seed 37 ops + skeleton OAS + validator: **½–1 dnia**  
- Z testami Contract i formal-decisions: **1–1,5 dnia**

Nie wciągać hydracji Organization „przy okazji”.
