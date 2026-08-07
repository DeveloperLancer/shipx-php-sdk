# 12 — Notatki projektowe SDK (PHP 8.1+)

Wzorzec architektury i toolchainu: [von-halsky-php-sdk](https://github.com/DeveloperLancer/von-halsky-php-sdk).
GitHub Actions / workflows — **nie kopiujemy** (poza lokalnymi skryptami Composer).

## Cele pakietu

- Composer: `dev-lancer/shipx-php-sdk` (do potwierdzenia)
- Namespace: `DevLancer\ShipX\`
- PHP **^8.1**, `declare(strict_types=1)`, klasy `final` + `readonly` tam gdzie w VH
- PSR-18 / PSR-17 (Symfony HttpClient domyślnie, Guzzle opcjonalnie przez factory)
- Zero framework lock-in
- **OpenAPI 3.x (`dev`)** utrzymywana w repo (InPost nie publikuje OAS) + `resources/contract` metadata
- SDK ≠ aplikacja (bez pollingu / queue / webhook server)

## Zależności (jak VH)

**require:** `ext-json`, `nyholm/psr7`, `psr/http-client`, `psr/http-factory`, `psr/http-message`, `symfony/http-client`

**require-dev:** `phpunit/phpunit` ^10.5, `phpstan/phpstan` + phpunit + strict-rules, `friendsofphp/php-cs-fixer`, `phpdocumentor/phpdocumentor`

**suggest:** `guzzlehttp/guzzle` → `GuzzleHttpClientFactory`

## Struktura katalogów (adaptacja VH → ShipX)

```
src/
  ShipXClient.php                 # public immutable entry (jak VonHalskyClient)
  OrganizationContext.php         # opcjonalnie — scoped org resources
  Auth/
    TokenProviderInterface.php
    StaticTokenProvider.php       # Bearer z Parcel Manager (bez OAuth refresh jak VH)
    AccessToken.php               # value jeśli potrzebny
  Environment/
    Environment.php               # sandbox() / production() / custom()
  Exception/
    ShipXException.php            # baza
    ApiException.php              # status, error, details, requestId, operationId
    BadRequestException.php
    NotFoundException.php
    ForbiddenException.php / AuthorizationException.php
    ValidationException.php       # validation_failed
    InvalidActionException.php
    ConfigurationException.php
    TransportException.php
    NetworkTransportException.php
    SerializationException.php
    ResponseMappingException.php
    ErrorDetail.php
  Http/
    RequestExecutor.php           # @internal PSR-18
    ApiResponse.php               # @template T + status + headers + X-Request-ID
    ResponseHeaders.php
    HttpClientDependencies.php
    SymfonyHttpClientFactory.php
    GuzzleHttpClientFactory.php
    Body/
      JsonRequestBodyEncoder.php
  Resource/
    OrganizationsResource.php
    ShipmentsResource.php
    LabelsResource.php
    PointsResource.php
    TrackingResource.php
    StatusesResource.php
    DispatchOrdersResource.php
  Model/                          # response + request DTO (domain)
    Organization/...
    Shipment/...
    Point/...
    Tracking/...
    DispatchOrder/...
    Common/ (Address, Money, Peer, Paginated...)
  Request/                        # list/filter options (OrganizationListOptions itd.)
  ValueObject/                    # OrganizationId, ShipmentId, TrackingNumber, ...
  Pagination/
    Page.php / PageResult.php     # mapowanie count/page/per_page/items
  Serialization/
    JsonResponseDecoder.php
    RequestNormalizer.php
    ApiExceptionFactory.php       # mapowanie error keys ShipX → exceptions
  Validation/
    RequestValidator.php          # length/range/list helpers (jak VH)
  Internal/
    *ResponseHydrator.php
  Webhook/                        # tylko DTO parsujące payloady (opcjonalnie później)
  Reliability/                    # RetryPolicy tylko jeśli naprawdę potrzebne (VH ma; ShipX MVP może odłożyć)

openapi/
  openapi.yaml                    # nasza speka dev (źródło kontraktu)

resources/contract/               # derived metadata (jak VH) — NIE pełny dump bez sensu
  README.md
  operations.json                 # inventory operacji z openapi.yaml
  implementation-coverage.json    # mapa SDK methods ↔ operations
  contract-lock.json              # hash speki / wersja
  validation-rules.json           # opcjonalnie
  formal-decisions.json

tools/
  contract/                       # PHP 8.1 CLI bez zbędnych deps
    validate-contract-data.php
    build-operation-manifest.php  # z openapi.yaml → operations.json
    check-drift.php               # speka vs lock
    README.md
  quality/
    check-documentation.php

tests/
  Unit/                           # Resource, Http, Serialization, ValueObject, Auth, Environment
  Contract/                       # walidacja artifacts + zgodność coverage
  Stage/                          # sandbox smoke (@group stage) — wyłączone z domyślnego test
  Support/                        # FakeHttpClient, fixtures helpers
  Fixture/                        # JSON responses z docs / sandbox

docs/knowledge-base/              # ta baza
```

Różnica vs VH: **nie ekstrahujemy** oficjalnego OAS z Redoc (nie ma).  
Źródłem kontraktu jest **nasz** `openapi/openapi.yaml`; tools budują z niego `resources/contract/*`.

## Auth (uproszczenie względem VH)

ShipX = long-lived Bearer z Managera, nie full OAuth2 PKCE.

```php
$client = ShipXClient::create(
    new StaticTokenProvider($token),
    Environment::sandbox(), // lub production()
);
```

`OrganizationContext` / `organizationId` w path — jak w VH scoped resources, albo domyślne org ID w config klienta (do decyzji w `formal-decisions.json`).

## Powierzchnia API (szkic)

```php
$shipx = ShipXClient::create($tokenProvider, Environment::sandbox());

$shipx->organizations()->list();
$shipx->organizations()->get($orgId);
$shipx->organizations()->statistics($orgId);

$shipx->shipments()->create($request); // ApiResponse<Shipment>, status=created
$shipx->shipments()->get($shipmentId);
$shipx->shipments()->list($orgId, $options);

$shipx->labels()->download($shipmentId, ...);      // binary w ApiResponse/DownloadedLabel
$shipx->labels()->downloadMany($orgId, $ids, ...);

$shipx->points()->list($options);
$shipx->points()->get($name);

$shipx->tracking()->get($trackingNumber); // security: [] — token opcjonalny / pomijany
$shipx->statuses()->list($options);

$shipx->dispatchOrders()->create($orgId, $request);
```

## Toolchain (skrypty Composer — jak VH)

| Script | Rola |
|---|---|
| `validate-project` | `composer validate --strict` + dump-autoload |
| `contract-check` | `tools/contract/validate-contract-data.php resources/contract` |
| `test` | PHPUnit bez `@group stage` |
| `test-stage` | PHPUnit tylko stage/sandbox |
| `phpstan` | level **7** — floor (w `quality`) |
| `phpstan:max` | level **9** — target (utrzymywać zielone od fazy 01) |
| `cs-check` / `cs-fix` | PHP-CS-Fixer PER-CS2.0 |
| `docs-check` / `docs-build` | phpDocumentor |
| `quality` | validate + contract + cs + phpstan + test + docs-check |

PHPStan: paths `src`, `tests`, `tools` (+ `examples` jeśli będą). Floor 7 / target 9 — patrz zasady planu.  
PHPUnit: `executionOrder=random`, `failOnRisky`, suites `unit` / `contract` / `stage`.

## Style kodu (z VH)

- `declare(strict_types=1);`
- `final class` dla Resource / Client / VO / większości Http
- Konstruktor property promotion + `readonly`
- Resource bierze `RequestExecutor` (+ opcjonalnie decoder)
- Hydracja w `Internal\*ResponseHydrator`
- Błędy API przez `ApiExceptionFactory` z `operationId`
- Testy unit z `FakeHttpClient` (bez sieci)
- Stage = prawdziwy sandbox, credentials poza repo (`var/` w `.gitignore`)

## Czego nie wkładać do core

- `waitUntilConfirmed()` / sleep-poll (tylko examples lub opt-in Support)
- Laravel/Symfony bridges w core
- Persistencja, cache Points, serwer webhooków
- Pełne kopiowanie `.github/workflows` z VH (na życzenie później)

## Kolejność implementacji

1. Szkielet Composer + CS + PHPStan + PHPUnit + `.gitignore` (`var/`, `build/`, `vendor/`)
2. `Environment`, `Exception/*`, `Http/*` (RequestExecutor, factories), `Auth/StaticTokenProvider`
3. `ShipXClient` + pusty/minimal Organizations
4. `openapi/openapi.yaml` skeleton + `tools/contract` + `resources/contract`
5. Organizations → Shipments (simplified) → Labels → Tracking/Statuses → Points → Dispatch Orders
6. Przy każdym resource: DTO + Resource + Unit test + update OpenAPI + coverage map
7. Stage smoke tests (sandbox)
8. Webhook DTOs / offer mode

## Otwarte decyzje (`formal-decisions.json`)

1. Czy `organizationId` jest wymagane w konstruktorze klienta, czy per-metoda / `OrganizationContext`
2. Tracking: klient bez tokena vs token ignorowany
3. Retry/jitter w MVP czy nie
4. Case `format=pdf` vs `Pdf` — normalizacja w SDK
5. Namespace package name dokładnie: `dev-lancer/shipx-php-sdk`?
