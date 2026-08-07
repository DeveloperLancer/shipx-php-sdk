# Faza 02 — Core runtime (Environment, Auth, Http, Exception, Client)

## Cel

Zbudować **warstwę transportową i publiczne wejście SDK** (`ShipXClient`) w stylu von-halsky — gotowe do podpinania Resource’ów w fazach 05+.

**Bez** endpointów domenowych, **bez** OpenAPI, **bez** retry/OAuth refresh/multipart.

Po tej fazie: można zbudować request Bearer do dowolnego URL Environment przez `RequestExecutor` (testy na `FakeHttpClient`), a błędy JSON ShipX mapują się na typed exceptions.

---

## Analiza (co było słabe w poprzedniej wersji)

| Problem | Skutek | Poprawka |
|---|---|---|
| Otwarte decyzje (org scoping A/B/C, default env, RateLimit, X-Request-ID „może później”) | Blokada implementacji | **Decyzje zamknięte** poniżej |
| `AccessToken` sugerowane „jak VH” (expiry + clock) | Zbędna złożoność — ShipX token z Managera jest long-lived | Uproszczony `AccessToken` **bez** `expiresAt` |
| Niejasne: czy Client wymaga tokena, a Tracking jest publiczne | Konflikt z fazą 08 | Executor: `?TokenProvider`; Client: **wymaga** tokena; public client = faza 08 |
| „ConflictException jeśli potrzebne” / RateLimit kopiowane z VH | Scope creep / martwy kod | RateLimit **out**; Conflict **out** z 02 (dodać gdy API zwróci 409) |
| Brak listy plików i kolejności | Trudny DoD | Manifest + kolejność jak w fazie 01 |
| Resource getters „zakomentowane albo brak” | Śmieci w API | **Zero** metod resource na Client w fazie 02 |
| `executeForm` / multipart z VH | Niepotrzebne dla ShipX MVP | **Nie** implementować |
| Słabe DoD (bez `quality` / phpstan:max) | Regresja vs faza 01 | DoD = pełne `composer quality` (+ max) |
| ApiExceptionFactory opisane tylko po `error` key | HTTP status też ma znaczenie | Mapowanie: **najpierw** znane `error` keys, **potem** fallback po status |

---

## Decyzje zamknięte (faza 02)

| # | Decyzja | Wartość |
|---|---|---|
| D20 | Default `ShipXClient::create()` environment | `Environment::production()` (sandbox jawnie) — jak VH |
| D21 | Org scoping (MVP) | **A** — `OrganizationId` jako argument metod resource (gdy powstaną). Bez `OrganizationContext` w 02; Context ewentualnie później, nie blokuje |
| D22 | `AccessToken` | `final` z `string $value` niepustym; **bez** expiry/clock |
| D23 | `ShipXClient` a token | Konstruktor / `create()` **wymagają** `TokenProviderInterface` |
| D24 | `RequestExecutor` a token | `?TokenProviderInterface` — `null` = brak `Authorization` (pod fazę 08 Tracking/Statuses) |
| D25 | User-Agent | `X-User-Agent: shipx-php-sdk`, `X-User-Agent-Version: {SdkVersion::VERSION}` |
| D26 | Wersja UA | `DevLancer\ShipX\SdkVersion::VERSION = '0.1.0'` (bump przy release; nie czytać Composer w hot path) |
| D27 | `X-Request-ID` | Executor **nie** generuje UUID sam; caller może podać w `$headers`. Auto-gen = faza 12 |
| D28 | RateLimit helper | **Nie** w fazie 02 (brak udokumentowanych headerów RL w ShipX) |
| D29 | Retry / RetryingHttpClient | **Nie** w fazie 02 |
| D30 | Form / Multipart executors | **Nie** |
| D31 | Resource methods na Client | **Żadnych** do fazy 05+ |
| D32 | Publiczne API Clienta | `create()`, konstruktor; executor **nie** jest publicznym geterem (testujemy Executor bezpośrednio) |
| D33 | Exception specjalizacje w 02 | Lista w §7 — bez Conflict/RateLimit/Unprocessable osobno; ShipX `validation_failed` → `ValidationException` (zwykle HTTP 400) |
| D34 | `ApiExceptionFactory` | W `Serialization\`; mapowanie ShipX JSON `{status,error,description,details}` |
| D35 | Binary responses | Nie w 02 (etykiety = faza 07); decoder zakłada JSON na success path |
| D36 | IT environments | Nie; tylko PL sandbox/production + `custom()` |
| D37 | Guzzle factory | Tak — z `MissingOptionalDependencyException` gdy brak pakietu |
| D38 | Default timeout | `30.0` s; walidacja `> 0` finite |
| D39 | `RequestDtoInterface` | Minimalny marker w `Model\` już w 02 (pod `executeDto`) |
| D40 | Notatka org scoping | Wpisać D21 do `resources/contract/formal-decisions.json` **w fazie 03** (w 02 wystarczy ten dokument) |

---

## Wejście

- Zamknięta [faza 01](phase-01-project-skeleton.md) (`composer quality` zielone, autoload OK, puste `src/`)
- Wzorzec VH: Environment, RequestExecutor, ApiResponse, factories, FakeHttpClient, exception tree — **adaptacja**, nie kopiuj OAuth/retry/multipart
- Knowledge-base: `02-environments-auth.md`, `03-conventions.md` (błędy)

## Wyjście

- `ShipXClient::create(TokenProvider, ?Environment, ?timeout)`
- `RequestExecutor` + JSON encode/decode + ApiExceptionFactory
- Unit testy bez sieci
- `composer quality` (+ `phpstan:max`) zielone
- README: status Phase 02 + minimalny snippet create (bez resource calls)

---

## Kolejność wykonania (obowiązkowa)

1. `SdkVersion` + `Exception\ShipXException` (+ Configuration / MissingOptional)
2. `Environment` + testy
3. `Auth\AccessToken`, `TokenProviderInterface`, `StaticTokenProvider` + testy
4. `Http\HttpClientDependencies`, `SymfonyHttpClientFactory`, `GuzzleHttpClientFactory` + testy
5. `Http\Body\JsonRequestBodyEncoder` + test
6. `Http\ResponseHeaders`, `Http\ApiResponse` + test
7. Exception tree (§7) + `ErrorDetail`
8. `Serialization\ApiExceptionFactory` + fixtures + testy
9. `Serialization\JsonResponseDecoder`, `RequestNormalizer`, `Model\RequestDtoInterface`
10. `Http\RequestExecutor` + FakeHttpClient support + testy
11. `ShipXClient` + test create (Bearer na Fake klient przez executor ścieżką pośrednią / integration-style unit)
12. README update
13. Bramka DoD

---

## 1. Environment

1.1. `final class Environment` — immutable; prywatny konstruktor.  
1.2. Pola: `string $id`, `string $apiBaseUrl` (bez trailing slash).  
1.3. **Uwaga vs VH:** ShipX nie potrzebuje `authorizationUrl` / `tokenUrl` w Environment.  
1.4. `sandbox()` → `https://sandbox-api-shipx-pl.easypack24.net`  
1.5. `production()` → `https://api-shipx-pl.easypack24.net`  
1.6. `custom(string $id, string $apiBaseUrl)` — walidacja id jak VH (`[a-z0-9][a-z0-9._-]{0,63}`); zakaz id `sandbox`/`production`.  
1.7. URL: absolute, HTTPS (HTTP tylko loopback), bez userinfo/fragment/query.  
1.8. Testy: happy, invalid URL, reserved id, trailing slash trim, http non-loopback rejected.

## 2. Auth

2.1. `AccessToken`: niepusty `string $value`; pusty → `ConfigurationException` (nie AuthenticationFlow — brak OAuth flow).  
2.2. `TokenProviderInterface::getAccessToken(): AccessToken`.  
2.3. `StaticTokenProvider` — trzyma `AccessToken` (konstruktor może też przyjąć `string` i zawinąć — **jedna** wygodna ścieżka; preferuj `AccessToken` jak VH + helper `StaticTokenProvider::fromString(string)`).  
2.4. Brak: PKCE, refresh, store, lock, clock.  
2.5. Testy: empty token; provider returns same instance/value.

## 3. HTTP factories

3.1. `HttpClientDependencies`: `ClientInterface`, `RequestFactoryInterface`, `StreamFactoryInterface`.  
3.2. **Bez** `performsRetries` / `withRetry()` w fazie 02 (prostsze niż VH).  
3.3. `SymfonyHttpClientFactory::create(float $timeout = 30.0)`:
   - Nyholm `Psr17Factory`
   - Symfony HttpClient: `verify_peer/host true`, `max_redirects: 0`, timeout/`max_duration`
3.4. `GuzzleHttpClientFactory::create(...)` — class_exists Guzzle; inaczej `MissingOptionalDependencyException`.  
3.5. Testy timeout ≤ 0; Symfony factory returns dependencies (bez realnego requestu).

## 4. RequestExecutor (`@internal`)

4.1. Konstruktor: `Environment`, `ClientInterface`, `RequestFactory`, `StreamFactory`, `?TokenProviderInterface = null`.  
4.2. `execute(method, path, query=[], headers=[], ?body=null): ResponseInterface`.  
4.3. Path rules (jak VH): bez `?`, `#`, `//`; łącz z baseUrl.  
4.4. Query: `http_build_query(..., PHP_QUERY_RFC3986)`; `null` values pomijane przed build (odfiltruj). Listy: wspieraj `list<scalar>` tak, by PHP zbudował `key[0]=` / powtarzalne klucze — **przetestuj** encoding pod `shipment_ids` w teście (może być `shipment_ids => [1,2]`).  
4.5. Domyślne headery (jeśli caller nie nadpisał case-insensitive):
   - `Accept: application/json`
   - `X-User-Agent`, `X-User-Agent-Version` (D25/D26)
4.6. Jeśli token provider ≠ null → `Authorization: Bearer {value}`.  
4.7. `executeJson(method, path, mixed $payload, query=[], headers=[])` — ustawia `Content-Type: application/json` jeśli brak.  
4.8. `executeDto(...)` — `RequestNormalizer` + `executeJson`.  
4.9. Mapowanie wyjątków PSR:
   - `NetworkExceptionInterface` → `NetworkTransportException`
   - `RequestExceptionInterface` → `InvalidTransportRequestException`
   - inne `ClientExceptionInterface` → `TransportException`  
4.10. **Nie** rzuca ApiException — to robi decoder na response.  
4.11. Testy FakeHttpClient: URI, Bearer obecny/nieobecny, JSON body, Accept, User-Agent, override headerów, invalid path.

## 5. Body encoder

5.1. `JsonRequestBodyEncoder::encode(mixed $payload): StreamInterface` — `json_encode` + `JSON_THROW_ON_ERROR` (+ `JSON_UNESCAPED_UNICODE`? **nie** — jak VH / bezpieczny default bez flags poza THROW; decyzja: tylko `JSON_THROW_ON_ERROR`).  
5.2. Test: array → stream contents; invalid (NAN) → SerializationException lub JsonException wrapped.

## 6. ApiResponse + headers

6.1. `ApiResponse<T>`: `data`, `statusCode`, `headers` (`ResponseHeaders`), `?string $requestId`.  
6.2. `requestId` z `X-Request-ID` (puste → null).  
6.3. `ResponseHeaders::fromResponse` — mapa safe (bez Authorization echo).  
6.4. Brak RateLimit.  
6.5. Test fromResponse.

## 7. Hierarchia Exception (komplet w 02)

```
ShipXException
├── ConfigurationException
├── MissingOptionalDependencyException
├── SerializationException
├── ResponseMappingException
├── TransportException
│   ├── NetworkTransportException
│   └── InvalidTransportRequestException
└── ApiException
    ├── BadRequestException          // invalid_parameter / generic 400
    ├── ValidationException          // validation_failed (+ details)
    ├── AuthenticationException      // 401 jeśli wystąpi
    ├── AuthorizationException       // access_forbidden, token_invalid, 403
    ├── NotFoundException            // resource_not_found, 404
    ├── InvalidActionException       // invalid_action
    └── ServerException              // 5xx
```

7.1. `ApiException` pola: `statusCode`, `?string $error` (klucz ShipX), `string $message` (description), `array $details` (`list<ErrorDetail>`), `array $safeHeaders`, `?string $requestId`, `string $operationId`, `?string $invalidBodyExcerpt`.  
7.2. `ErrorDetail`: `string $field`, `list<string> $codes` (np. `email` → `['invalid']`).  
7.3. ShipX `details` object → lista ErrorDetail (klucz = field, value = list of strings; nested tolerancyjnie).  
7.4. Bez Conflict / RateLimit w 02.

## 8. ApiExceptionFactory

8.1. `fromResponse(ResponseInterface $response, string $operationId): ApiException`.  
8.2. Parse body JSON; oczekuj shape ShipX; przy invalid body — excerpt + generic ApiException/Server wg status.  
8.3. Preferencja typu wyjątku:

| Warunek | Exception |
|---|---|
| `error === validation_failed` | `ValidationException` |
| `error === resource_not_found` | `NotFoundException` |
| `error === access_forbidden` \|\| `token_invalid` | `AuthorizationException` |
| `error === invalid_action` | `InvalidActionException` |
| `error === invalid_parameter` | `BadRequestException` |
| else status 401 | `AuthenticationException` |
| else status 403 | `AuthorizationException` |
| else status 404 | `NotFoundException` |
| else status 400 | `BadRequestException` |
| else 5xx | `ServerException` |
| else | `ApiException` |

8.4. Message = `description` z JSON, fallback template z HTTP code.  
8.5. Fixtures w `tests/Fixture/Error/`: `validation_failed.json`, `resource_not_found.json`, `access_forbidden.json`, `invalid_action.json`.  
8.6. Test każdego mapowania + invalid JSON body.

## 9. Serialization (minimal)

9.1. `JsonResponseDecoder`:
   - status ∉ 2xx → `ApiExceptionFactory::fromResponse`
   - 204/205 + empty → `null` (przyda się przy DELETE w fazie 10)
   - success → `decodeObject` / `decodeList` / ewentualnie `decode` raw array
   - złe JSON / zły kształt → `ResponseMappingException`  
9.2. `RequestNormalizer::normalize(RequestDtoInterface|array): array` — `jsonSerialize()` lub passthrough array.  
9.3. `Model\RequestDtoInterface extends \JsonSerializable`.  
9.4. Test decoder success + error path (nie woła sieci).

## 10. ShipXClient

10.1. `final class ShipXClient`  
10.2. Konstruktor: `Environment $environment`, `TokenProviderInterface $tokenProvider`, `HttpClientDependencies $http` — buduje prywatny `RequestExecutor` (token **non-null**).  
10.3. `public static function create(TokenProviderInterface $tokenProvider, ?Environment $environment = null, float $timeout = 30.0): self`  
10.3a. **Faza 08 doda** `createPublic()` + dual executor (public ops bez Bearer) — w 02 wystarczy nullable TokenProvider na Executor i Client z wymaganym tokenem.  
10.4. Brak publicznego `executor()` — zasoby w 05+ dostaną executor z Clienta (wewnętrzny konstruktor resource / package-level). **Wzorzec VH:** Client przekazuje `$this->executor` do `new OrganizationsResource($this->executor)`. W fazie 02 nie ma resource — executor zostaje private; testy Executor osobno.  
10.5. Aby Resource w 05 dostał executor bez public API leak: dodać już w 02 metodę `@internal public function executor(): RequestExecutor` **albo** trzymać executor i w 05 dodać internal accessor. **Decyzja D41:** `@internal public function executor(): RequestExecutor` już w 02 (jak praktyka „internal used by resources”).  
10.6. Test: `create()` z Fake dependencies — wywołaj `executor()->execute('GET', '/v1/organizations')` i asertyj Bearer + host production/sandbox.

## 11. Test Support

11.1. `tests/Support/FakeHttpClient` — kolejka Response|ClientException (jak VH).  
11.2. `FakeNetworkException`, `FakeRequestException` implementujące PSR.  
11.3. Helper budujący JSON Response (Nyholm) — opcjonalnie w Support.  
11.4. Zero realnej sieci.

## 12. Manifest plików (utworzyć)

### src/

```
src/SdkVersion.php
src/ShipXClient.php
src/Environment/Environment.php
src/Auth/AccessToken.php
src/Auth/TokenProviderInterface.php
src/Auth/StaticTokenProvider.php
src/Exception/ShipXException.php
src/Exception/ConfigurationException.php
src/Exception/MissingOptionalDependencyException.php
src/Exception/SerializationException.php
src/Exception/ResponseMappingException.php
src/Exception/TransportException.php
src/Exception/NetworkTransportException.php
src/Exception/InvalidTransportRequestException.php
src/Exception/ApiException.php
src/Exception/BadRequestException.php
src/Exception/ValidationException.php
src/Exception/AuthenticationException.php
src/Exception/AuthorizationException.php
src/Exception/NotFoundException.php
src/Exception/InvalidActionException.php
src/Exception/ServerException.php
src/Exception/ErrorDetail.php
src/Http/HttpClientDependencies.php
src/Http/SymfonyHttpClientFactory.php
src/Http/GuzzleHttpClientFactory.php
src/Http/RequestExecutor.php
src/Http/ApiResponse.php
src/Http/ResponseHeaders.php
src/Http/Body/JsonRequestBodyEncoder.php
src/Model/RequestDtoInterface.php
src/Serialization/JsonResponseDecoder.php
src/Serialization/RequestNormalizer.php
src/Serialization/ApiExceptionFactory.php
```

### tests/

```
tests/Support/FakeHttpClient.php
tests/Support/FakeNetworkException.php
tests/Support/FakeRequestException.php
tests/Fixture/Error/validation_failed.json
tests/Fixture/Error/resource_not_found.json
tests/Fixture/Error/access_forbidden.json
tests/Fixture/Error/invalid_action.json
tests/Unit/Environment/EnvironmentTest.php
tests/Unit/Auth/StaticTokenProviderTest.php
tests/Unit/Auth/AccessTokenTest.php
tests/Unit/Http/HttpClientFactoryTest.php
tests/Unit/Http/RequestExecutorTest.php
tests/Unit/Http/JsonRequestBodyEncoderTest.php
tests/Unit/Http/ApiResponseTest.php
tests/Unit/Serialization/ApiExceptionFactoryTest.php
tests/Unit/Serialization/JsonResponseDecoderTest.php
tests/Unit/Serialization/RequestNormalizerTest.php
tests/Unit/ShipXClientTest.php
```

12.1. `AutoloadSmokeTest` z fazy 01 **zostaje**.  
12.2. Brak plików OpenAPI / contract tools.

## 13. README (update)

13.1. Status: **Phase 02 — core runtime**.  
13.2. Minimalny snippet:

```php
$client = \DevLancer\ShipX\ShipXClient::create(
    \DevLancer\ShipX\Auth\StaticTokenProvider::fromString($token),
    \DevLancer\ShipX\Environment\Environment::sandbox(),
);
// Resources arrive in later phases (Organizations, Shipments, …)
```

13.3. Podkreślić: brak pollingu; token z Parcel Manager.  
13.4. Linki do knowledge-base bez zmian.

## 14. Czego świadomie NIE robić

14.1. Organizations / Shipments / Points / Tracking resources  
14.2. OpenAPI / `resources/contract` artifacts  
14.3. OrganizationContext  
14.4. OAuth / refresh / PKCE  
14.5. Retry, RateLimit, multipart, form-urlencoded  
14.6. Binary label handling  
14.7. Generowanie X-Request-ID  
14.8. IT base URLs  
14.9. `waitUntilConfirmed`  
14.10. Prawdziwe wywołania sandbox w testach Unit

---

## Definition of Done (komendy)

```bash
composer validate-project
composer cs-check
composer phpstan
composer phpstan:max
composer test
composer docs-check
composer quality
```

Checklist:

- [ ] Wszystkie komendy exit 0
- [ ] Manifest §12 kompletny (brak resource classes)
- [ ] `ShipXClient::create` + `executor()` @internal działają w teście z FakeHttpClient
- [ ] RequestExecutor: Bearer on/off, User-Agent, JSON POST, error mapping covered
- [ ] ApiExceptionFactory pokrywa klucze z §8.3 (testy)
- [ ] Brak OAuth/retry/multipart/RateLimit w `src/`
- [ ] README = Phase 02 + snippet
- [ ] Zero zmian wymagających `contract-check`

## Kryteria odbioru (review)

- Czy da się napisać Resource w fazie 05 wyłącznie z `RequestExecutor` + `JsonResponseDecoder` bez zmiany core?
- Czy Tracking w fazie 08 da się zrobić przez `RequestExecutor` z `tokenProvider: null` bez łamania Client API (Client nadal wymaga tokena — OK)?
- Czy publiczne API nie wycieka PSR response bez ApiResponse/Decoder w happy-path resource (resource = później)?

## Handoff → faza 03

Faza 03 bierze:

- znane shape błędów (`ShipXError` w OAS = pola ApiException)
- security bearer
- servers sandbox/production z Environment
- D21 org scoping → `formal-decisions.json`
- operationId convention już używaną w factory testach (np. `getOrganizationsV1` w fixture testach)

→ [phase-03-openapi-contract.md](phase-03-openapi-contract.md)

## Szacunek (orientacyjny)

- Z wzorcem VH pod ręką: **1–2 dni**  
- Bez pośpiechu + staranne testy factory/executor: **2–3 dni**

Nie wciągać OpenAPI ani Organizations „przy okazji”.
