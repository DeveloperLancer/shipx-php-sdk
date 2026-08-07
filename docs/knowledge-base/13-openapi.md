# 13 — OpenAPI (deliverable SDK)

InPost **nie publikuje** oficjalnego OpenAPI/Swagger dla ShipX — tylko Confluence + Postman.

Dodatkowy cel tego repo: **utrzymać własną specyfikację OpenAPI 3.x** opisującą ShipX (PL), synchronizowaną z tym, co pokrywa SDK.

## Cel

| Co | Opis |
|---|---|
| Format | OpenAPI **3.0.3** (YAML) |
| Zakres listy ops | `resources/contract/operations.json` (pełny inwentarz) |
| Zakres pathy OAS | Endpointy zaimplementowane (+ schemas wspólne); pathy dokładane fazami |
| Środowiska w `servers` | sandbox (dev) + production |
| Użycie | dokumentacja, kontrakty testów, Postman import, review API |

Nazwa robocza wersji: **`dev`** — living spec, nie „oficjalna” InPost. Jasno oznaczona jako community/SDK-maintained.

## Lokalizacja w repo

```
openapi/
  openapi.yaml                 # źródło kontraktu (my utrzymujemy — InPost nie daje OAS)

resources/contract/            # derived metadata (wzorzec von-halsky-php-sdk)
  operations.json
  implementation-coverage.json
  contract-lock.json
  formal-decisions.json
  README.md

tools/contract/                # PHP CLI: build manifest, validate, drift vs openapi.yaml
```

Na start: monolit `openapi/openapi.yaml`. Split `paths/` / `components/` gdy urośnie.

**Różnica vs von-halsky:** tam oficjalny OAS jest lokalnym inputem w `var/` (niecommitowany); tu speka jest **naszym** deliverable i leży w `openapi/`.

## servers (dev + prod)

```yaml
servers:
  - url: https://sandbox-api-shipx-pl.easypack24.net
    description: Sandbox / development (PL)
  - url: https://api-shipx-pl.easypack24.net
    description: Production (PL)
```

IT (`api-shipx-it…`) — opcjonalnie później jako osobny server / tag.

## Security

```yaml
components:
  securitySchemes:
    bearerAuth:
      type: http
      scheme: bearer
      description: Token z Parcel Manager (API ShipX)
security:
  - bearerAuth: []
```

Wyjątki bez auth: `GET /v1/tracking/{tracking_number}`, `GET /v1/tracking/{tracking_number}/service_history`, `GET /v1/statuses`, `GET /v1/services` — `security: []` na operacji.

## Zasady utrzymania

1. **Spec idzie razem z kodem SDK** — nowy resource w PHP ⇒ update OpenAPI path + coverage + lock w tym samym PR.
2. **Kanoniczna lista operacji** = `resources/contract/operations.json` (37 z inwentarza). OAS paths ⊆ inventory; OAS **nie** jest jedynym źródłem listy planned ops.
3. Spec opisuje **rzeczywiste zachowanie** API (async `created`, binary labels), nie „idealny” sync flow.
4. Binary labels: `content` z `application/pdf`, `application/octet-stream`, ewentualnie `application/zip`.
5. Wspólne schematy błędów (`ShipXError`) i meta kolekcji.
6. OpenAPI **3.0.3**; `info.version` = **`1.1`** (oficjalna etykieta InPost: kolekcja Postman `API ShipX 1.1`; ścieżki API = `/v1`). Nie mylić z wersją pakietu Composer/`SdkVersion`.
7. Public: tracking, statuses, **services** → `security: []`.

Szczegóły fazy wdrożenia: [`../implementation-plan/phase-03-openapi-contract.md`](../implementation-plan/phase-03-openapi-contract.md).
Inwentarz: [`15-endpoints-inventory.md`](15-endpoints-inventory.md).
