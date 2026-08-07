# Faza 08 — ShipXClient (public vs authed)

Rozszerza D23/D24 z fazy 02: Executor już wspiera `?TokenProvider`; Client dziś zawsze wymaga tokena.

## 1. Stan wewnętrzny

```php
final class ShipXClient
{
    private readonly RequestExecutor $publicExecutor;
    private readonly ?RequestExecutor $authedExecutor;

    /** @internal */
    public function executor(): RequestExecutor; // throws ConfigurationException if public-only

    /** @internal */
    public function publicExecutor(): RequestExecutor; // always present, never sends Authorization

    public function isAuthenticated(): bool;
}
```

## 2. Fabryki

| Factory | Token | Użycie |
|---|---|---|
| `create(TokenProvider, ?Environment, timeout)` | tak | pełne SDK; public ops bez Bearer |
| `createPublic(?Environment, timeout)` | nie | tylko tracking / statuses / services |

Konstruktor publiczny (DI) — decyzja implementacyjna:

- **Opcja A (zalecana):** prywatny konstruktor + fabryki; opcjonalnie `createWithHttp(Environment, HttpClientDependencies, ?TokenProvider)` jeśli potrzeba testów DI.  
- **Opcja B:** zachować publiczny `__construct(Environment, TokenProvider, Http)` dla BC + dodać static `createPublic`; dual executor wewnątrz `create` / nowego konstruktora.

**Locked:** nie łamać `ShipXClient::create(TokenProvider, …)` signature. `createPublic` nowy. Publiczny konstruktor authed może zostać; dla `createPublic` użyć prywatnej ścieżki fabryki albo `__construct` z `?TokenProvider` — jeśli zmiana konstruktora, zaktualizuj testy i PHPDoc.

Preferencja planu:

```php
private function __construct(
    Environment $environment,
    HttpClientDependencies $http,
    ?TokenProviderInterface $tokenProvider,
) { … }

public static function create(TokenProviderInterface $tokenProvider, …): self
public static function createPublic(?Environment $environment = null, float $timeout = 30.0): self
```

Jeśli dziś istnieją testy wołające `new ShipXClient(...)`, dostosuj je.

## 3. Guard auth resources

```php
public function organizations(): OrganizationsResource
{
    return new OrganizationsResource($this->requireAuthedExecutor());
}

private function requireAuthedExecutor(): RequestExecutor
{
    if ($this->authedExecutor === null) {
        throw new ConfigurationException(
            'ShipXClient was created without a token (createPublic). Use ShipXClient::create(...) for authenticated resources.',
        );
    }
    return $this->authedExecutor;
}
```

To samo dla `shipments()`, `labels()` (i przyszłych Bearer resources).

## 4. Public resources wiring

```php
public function tracking(): TrackingResource
{
    return new TrackingResource($this->publicExecutor());
}

public function statuses(): StatusesResource { … }
public function services(): ServicesResource { … }
```

## 5. Testy Client (minimum)

| # | Case |
|---|---|
| C1 | `createPublic` → tracking GET **bez** `Authorization` |
| C2 | `create` → organizations **z** Bearer; tracking **bez** Bearer |
| C3 | `createPublic` → `organizations()` / `shipments()` / `labels()` throws `ConfigurationException` |
| C4 | `isAuthenticated()` true/false |

Plik: `tests/Unit/ShipXClientPublicTest.php` (lub rozszerzenie istniejącego Client testu).
