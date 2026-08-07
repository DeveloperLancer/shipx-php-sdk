# Faza 05 — Organizations (plan wdrożenia)

## Cel

Pierwszy **kompletny resource domenowy** end-to-end na istniejącym runtime (fazy 01–04):

`ShipXClient::organizations()` → `OrganizationsResource` → `RequestExecutor::execute` → `JsonResponseDecoder::decodeObject` → `OrganizationResponseHydrator` → `ApiResponse<T>`  
+ pierwsze niepuste OpenAPI `paths` + coverage **3/37**.

| Method | Path | operationId | Public method |
|---|---|---|---|
| `GET` | `/v1/organizations` | `getOrganizationsV1` | `OrganizationsResource::list()` |
| `GET` | `/v1/organizations/{organization_id}` | `getOrganizationByIdV1` | `OrganizationsResource::get()` |
| `GET` | `/v1/organizations/{organization_id}/statistics` | `getOrganizationStatisticsV1` | `OrganizationsResource::statistics()` |

Źródło behawioralne: [04-organizations.md](../knowledge-base/04-organizations.md).

---

## Stan wejściowy (po fazach 01–04 + hotfix)

| Element | Stan | Uwaga dla 05 |
|---|---|---|
| `ShipXClient` + `executor()` `@internal` | Gotowe | Dodać tylko `organizations()` |
| `RequestExecutor::execute` (GET + query + headers) | Gotowe | **Bez** `executeJson` w tej fazie |
| `JsonResponseDecoder::decodeObject` | Gotowe | Lista org = **object** z `items`, nie root array |
| `ApiResponse` / `FakeHttpClient` | Gotowe | Wzorzec testów jak `RequestExecutorTest` |
| `OrganizationId`, `Address`, `Page`/`PageResult`, `DateTimeParser`, `CommonResponseHydrator` | Gotowe | Reużyć; nie kopiować address/datetime |
| `operations.json` = 37, coverage = 0 | Gotowe | Tylko 3× `sdkStatus` + coverage + lock counts/sha |
| `openapi/openapi.yaml` | Skeleton + common schemas | **Pierwsze 3 paths**; schemy trzymać wyłącznie w `components.schemas` |
| `contract-check` | Wymusza schemas + lokalne `$ref` | Po edycji OAS obowiązkowo `composer contract-check` |

**Nie zaczynać 05**, dopóki lokalnie nie przechodzi: `composer quality` + `composer phpstan:max`.

---

## Analiza ryzyka (z audytu 01–04)

| Ryzyko | Skutek | Mitigacja w 05 |
|---|---|---|
| Złe wcięcie YAML przy doklejaniu paths/schemas | Martwe `$ref`, fałszywie zielony check historycznie | Schemy tylko pod `components.schemas`; po edycji parse + `contract-check` |
| `decodeList` jak VH Organizations | Zła hydracja listy ShipX | **D90**: `decodeObject` + `items[]` |
| Rebuild całego `operations.json` | Zepsucie locked 37 | Tylko patch 3 ops + coverage + lock |
| `lock.implementedCount` ≠ coverage | Fail `contract-check` | Bump **obu** do `3` w tym samym PR |
| OrganizationContext „przy okazji” | Sprzeczność z D21 | **D93**: bez Context |
| ExtensibleEnum dla każdej usługi | Scope creep | **D92**: `list<string>` |
| Hardcoded OAS sha w testach | Już naprawione | Nie wracać do stałych hash w testach |

---

## Decyzje zamknięte (faza 05)

| # | Decyzja | Wartość |
|---|---|---|
| D90 | `list()` return | `ApiResponse<PageResult<Organization>>` |
| D91 | Contact | `Model\Organization\ContactPerson` — `?id`, first/last/email/phone; **nie** Peer |
| D92 | `services` / `carriers` | `list<string>`; brakujące / null → `[]` |
| D93 | OrganizationContext | **Nie** |
| D94 | Path param OAS | zawsze `{organization_id}` |
| D95 | Accept-Language | Opcjonalnie na `list` (i `get`); header tylko gdy ustawiony; wartości jak OAS enum: `pl_PL` \| `en_GB` \| `keys` |
| D96 | Resource ctor | `RequestExecutor` + default `JsonResponseDecoder`; Client: `new OrganizationsResource($this->executor())` |
| D97 | sdkStatus | 3 ops → `implemented`; reszta bez zmian |
| D98 | Coverage / lock counts | `implementedCount: 3` w coverage **i** `contract-lock.json` |
| D99 | Write org | Brak — API nie daje create/update |
| D100 | Fixtures | Statyczne JSON (kb/examples), nie sandbox w Unit |
| D101 | Paginacja query | `Page` null → **bez** `page`/`per_page`; gdy podany → `Page::toQuery()` |
| D102 | Instancja resource | **Nowa** przy każdym `organizations()` |
| D103 | Wymagane pola Organization | `id` (int ≥1), `name` (non-empty string); reszta nullable / default |
| D104 | Hydracja VO z response | `OrganizationId::fromInt` / datetime / address przez common; błędy VO → wrap w `ResponseMappingException` (jak Money w Common hydratorze) |
| D105 | Statistics | Wszystkie trzy inty wymagane: `to_send`, `in_logistics`, `delivered` |
| D106 | Tags OAS | `tags: [Organizations]` na 3 pathach; opcjonalnie top-level `tags` |
| D107 | Contract po 05 | Validator D53: OAS operationId ⊆ inventory (zostanie ćwiczone pierwszymi pathami) |
| D108 | Test helper | Prywatny helper w teście resource: Fake + `RequestExecutor` + Resource (bez obowiązkowego `ShipXClient::create`) |

---

## Wejście / wyjście

**Wejście:** zamknięte 01–04 (quality zielone), kb Organizations, 3 ops w inventory ze `phase: 5`.

**Wyjście:**

- Read-only Organizations w publicznym API SDK  
- OpenAPI: 3 paths + schemas Organization*  
- Coverage 3/37, lock sha + `implementedCount: 3`  
- README Phase 05 + snippet  
- `composer quality` + `phpstan:max` zielone  

---

## Kolejność wykonania (obowiązkowa)

1. Modele response: `Organization`, `ContactPerson`, `OrganizationStatistics`  
2. `Internal\OrganizationResponseHydrator` (+ unit test hydratora na fixtures)  
3. `Request\OrganizationListOptions`  
4. `Resource\OrganizationsResource` (`list` / `get` / `statistics`)  
5. `ShipXClient::organizations()`  
6. Fixtures error + Unit tests resource (FakeHttpClient)  
7. OpenAPI: schemas + 3 paths (uwaga na indentację)  
8. Contract: coverage + `sdkStatus` ×3 + lock (`implementedCount` + sha)  
9. `composer contract-check` (musi złapać złe `$ref` / nieznany operationId)  
10. README  
11. Bramka DoD  

Nie mieszać create shipment / Points / Tracking.

---

## 1. Modele response

### 1.1. `Model\Organization\Organization` (`ResponseDtoInterface`)

| PHP | JSON | Typ | Reguła |
|---|---|---|---|
| `href` | `href` | `?string` | optional |
| `id` | `id` | `OrganizationId` | **required** |
| `ownerId` | `owner_id` | `?int` | optional |
| `name` | `name` | `string` | **required** non-empty |
| `taxId` | `tax_id` | `?string` | |
| `bankAccountNumber` | `bank_account_number` | `?string` | |
| `carriers` | `carriers` | `list<string>` | default `[]` |
| `services` | `services` | `list<string>` | default `[]` |
| `address` | `address` | `?Address` | via Common |
| `invoiceAddress` | `invoice_address` | `?Address` | |
| `contactPerson` | `contact_person` | `?ContactPerson` | |
| `createdAt` | `created_at` | `?DateTimeImmutable` | via DateTimeParser |
| `updatedAt` | `updated_at` | `?DateTimeImmutable` | |

Nieznane klucze JSON: **ignorować**.

### 1.2. `ContactPerson`

`?int $id`, `?string $firstName`, `$lastName`, `$email`, `$phone`  
JSON: `first_name`, `last_name`, …  
Bez `address`.

### 1.3. `OrganizationStatistics`

`int $toSend`, `$inLogistics`, `$delivered` ← `to_send`, `in_logistics`, `delivered`.

---

## 2. Hydrator — `Internal\OrganizationResponseHydrator`

```text
organization(array $data, string $path = '$'): Organization
organizationList(array $collection, string $path = '$'): PageResult<Organization>
statistics(array $data, string $path = '$'): OrganizationStatistics
contactPerson(?array $data, string $path): ?ContactPerson
```

### 2.1. `organizationList`

1. `CommonResponseHydrator::pageMeta($collection)` → count/page/per_page/href/total_pages  
2. `items` musi być listą (inaczej `ResponseMappingException`)  
3. Każdy element object → `organization($item, '$.items[i]')`  
4. Zwróć `new PageResult($orgs, count, page, perPage, href, totalPages)`

### 2.2. Błędy

Zły kształt / brak required → `ResponseMappingException` z JSON path.  
`InvalidRequestException` z `OrganizationId::fromInt` → wrap (D104).

---

## 3. Options — `Request\OrganizationListOptions`

```php
final class OrganizationListOptions
{
    public function __construct(
        public readonly ?Page $page = null,
        public readonly ?string $acceptLanguage = null, // pl_PL|en_GB|keys|null
    ) {}
}
```

Walidacja language (gdy nie null): tylko trzy dozwolone wartości → `InvalidRequestException`.  
`get()` może przyjąć `?string $acceptLanguage = null` bez osobnej klasy (minimum DoD).

---

## 4. `OrganizationsResource`

```php
final class OrganizationsResource
{
    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {}

    /** @return ApiResponse<\DevLancer\ShipX\Pagination\PageResult<\DevLancer\ShipX\Model\Organization\Organization>> */
    public function list(?OrganizationListOptions $options = null): ApiResponse;

    /** @return ApiResponse<\DevLancer\ShipX\Model\Organization\Organization> */
    public function get(OrganizationId $organizationId, ?string $acceptLanguage = null): ApiResponse;

    /** @return ApiResponse<\DevLancer\ShipX\Model\Organization\OrganizationStatistics> */
    public function statistics(OrganizationId $organizationId): ApiResponse;
}
```

### 4.1. Wspólny flow metody

```text
$response = $executor->execute(METHOD, PATH, $query, $headers);
$payload  = $decoder->decodeObject($response, OPERATION_ID); // never null for these GETs
$data     = OrganizationResponseHydrator::...( $payload );
return ApiResponse::fromResponse($data, $response);
```

Pusty 204 nie jest oczekiwany — jeśli `decodeObject` zwróci `null`, rzuć `ResponseMappingException`.

### 4.2. list

- Path: `/v1/organizations`  
- Query: `$options?->page?->toQuery() ?? []`  
- Header `Accept-Language` tylko gdy ustawiony  
- operationId: `getOrganizationsV1`

### 4.3. get

- Path: `/v1/organizations/{id}` z `(string) $organizationId` / `$organizationId->value`  
- operationId: `getOrganizationByIdV1`

### 4.4. statistics

- Path: `/v1/organizations/{id}/statistics`  
- operationId: `getOrganizationStatisticsV1`

### 4.5. Błędy HTTP

Bez lokalnego matchowania — decoder → `ApiExceptionFactory`  
Unit: 404 → `NotFoundException` + `operationId`; 403 → `AuthorizationException`.

---

## 5. `ShipXClient`

```php
public function organizations(): OrganizationsResource
{
    return new OrganizationsResource($this->executor());
}
```

D102: bez cache.  
Opcjonalny smoke test: `create()` zwraca client z działającym `organizations()` (bez HTTP) **albo** tylko resource testy — minimum: resource + Fake.

---

## 6. OpenAPI

### 6.1. Schemas (pod `components.schemas`!)

- `ContactPerson`  
- `Organization`  
- `OrganizationStatistics`  
- `OrganizationListResponse` — allOf / object: pola `PaginatedMeta` + `items: Organization[]`  
  (albo inline w response 200; preferowana nazwana schema)

### 6.2. Paths

Trzy pathy jak w tabeli celu; parameters:

- list: `$ref` Page, PerPage, AcceptLanguage  
- get/statistics: `$ref` OrganizationIdPath (+ AcceptLanguage na get opcjonalnie)  

Responses: `200` + `$ref` BadRequest / Forbidden / NotFound / ServerError (już w components).

### 6.3. Po zapisie

```bash
php tools/contract/hash-openapi.php
# wklej openapiSha256 + ustaw implementedCount: 3 w contract-lock.json
composer contract-check
```

**Uwaga:** nie wklejać schemas pod `headers` (regresja z fazy 04).

`operationsCount` nadal **37**.

---

## 7. Contract / coverage

### 7.1. `implementation-coverage.json`

```json
{
  "schemaVersion": 1,
  "operationsCount": 37,
  "implementedCount": 3,
  "implementedOperations": [
    { "operationId": "getOrganizationsV1", "publicMethod": "OrganizationsResource::list()" },
    { "operationId": "getOrganizationByIdV1", "publicMethod": "OrganizationsResource::get()" },
    { "operationId": "getOrganizationStatisticsV1", "publicMethod": "OrganizationsResource::statistics()" }
  ]
}
```

### 7.2. `operations.json`

Tylko te 3 wpisy: `"sdkStatus": "implemented"`.

### 7.3. `contract-lock.json`

- `implementedCount: 3`  
- nowy `openapiSha256`  
- `checkedAt` na dzień wdrożenia  

### 7.4. Test Contract (lekki)

Istniejące testy hash↔lock wystarczą.  
Opcjonalnie: assert, że 3 OAS paths mają operationId z inventory (validator D53 już to robi przy `contract-check`).

---

## 8. Manifest plików

```
src/Model/Organization/Organization.php
src/Model/Organization/ContactPerson.php
src/Model/Organization/OrganizationStatistics.php
src/Request/OrganizationListOptions.php
src/Resource/OrganizationsResource.php
src/Internal/OrganizationResponseHydrator.php
src/ShipXClient.php                              # + organizations()

tests/Unit/Resource/OrganizationsResourceTest.php
tests/Unit/Internal/OrganizationResponseHydratorTest.php
tests/Unit/Request/OrganizationListOptionsTest.php   # language invalid — opcjonalne, zalecane
tests/Fixture/Organization/list.json
tests/Fixture/Organization/get.json
tests/Fixture/Organization/statistics.json
tests/Fixture/Organization/not_found.json            # może reuse Fixture/Error/resource_not_found.json
tests/Fixture/Organization/forbidden.json            # lub reuse access_forbidden.json

openapi/openapi.yaml
resources/contract/implementation-coverage.json
resources/contract/operations.json
resources/contract/contract-lock.json
README.md
```

---

## 9. Fixtures (kształt)

### 9.1. `get.json` / item w `list.json`

Wzór z kb (uproszczony, walidowalny):

```json
{
  "href": "https://sandbox-api-shipx-pl.easypack24.net/v1/organizations/1",
  "id": 1,
  "owner_id": 11,
  "name": "ShipX",
  "tax_id": "PL1234567890",
  "bank_account_number": null,
  "carriers": ["inpost_locker", "inpost_courier"],
  "services": ["inpost_locker_standard", "inpost_courier_standard"],
  "address": {
    "street": "Malborska",
    "building_number": "130",
    "city": "Kraków",
    "post_code": "31-209",
    "country_code": "PL"
  },
  "invoice_address": null,
  "contact_person": {
    "email": null,
    "phone": null,
    "first_name": null,
    "last_name": null
  },
  "created_at": "2024-01-15T10:00:00+01:00",
  "updated_at": "2024-06-15T12:30:00+02:00"
}
```

### 9.2. `list.json`

Object: `href`, `count`, `page`, `per_page`, `items: [ … ]` (1–2 orgi).  
`total_pages` opcjonalnie null / pominięte.

### 9.3. `statistics.json`

```json
{ "to_send": 23, "in_logistics": 31, "delivered": 58 }
```

---

## 10. Testy Unit (minimum DoD)

| # | Test | Assert |
|---|---|---|
| 10.1 | list happy | `PageResult` z N items; `data` typed; status 200 |
| 10.2 | list + Page | URI zawiera `page` & `per_page` |
| 10.3 | list bez Page | URI **bez** query page/per_page |
| 10.4 | list auth/host | Bearer + sandbox/production host z Environment |
| 10.5 | list Accept-Language | header gdy ustawiony; brak gdy null |
| 10.6 | get | path z id; `services`/`carriers` zhydratowane |
| 10.7 | statistics | trzy inty |
| 10.8 | get 404 | `NotFoundException`, `operationId === getOrganizationByIdV1` |
| 10.9 | get 403 | `AuthorizationException` |
| 10.10 | hydrator | null `invoice_address` / `contact_person`; brak `services` → `[]` |
| 10.11 | hydrator bad | brak `id`/`name` → `ResponseMappingException` |

Bez Stage/sandbox live.

**Helper testowy (szkic):**

```php
private function resource(FakeHttpClient $http, Environment $env = null): OrganizationsResource
{
    $psr = new Psr17Factory();
    $executor = new RequestExecutor(
        $env ?? Environment::sandbox(),
        $http,
        $psr,
        $psr,
        StaticTokenProvider::fromString('test-token'),
    );
    return new OrganizationsResource($executor);
}
```

---

## 11. README

Status: **Phase 05 — Organizations**.

```php
$client = \DevLancer\ShipX\ShipXClient::create(
    \DevLancer\ShipX\Auth\StaticTokenProvider::fromString($token),
    \DevLancer\ShipX\Environment\Environment::sandbox(),
);

$page = $client->organizations()->list()->data;
$org = $client->organizations()->get(
    \DevLancer\ShipX\ValueObject\OrganizationId::fromInt(1),
)->data;
$stats = $client->organizations()->statistics(
    \DevLancer\ShipX\ValueObject\OrganizationId::fromInt(1),
)->data;

// $org->services — co wolno przy create shipment (faza 06)
```

Wspomnieć: token Parcel Manager musi mieć dostęp do org; brak Context — `OrganizationId` per wywołanie.

---

## 12. Czego świadomie NIE robić

12.1. Create/update/delete organization  
12.2. Shipments / labels / dispatch  
12.3. OrganizationContext / default org na Client  
12.4. Stage smoke w DoD  
12.5. Zmiana `operationsCount` (nadal 37)  
12.6. `ServiceId` / pełne ExtensibleEnum usług  
12.7. Polling / webhooks  
12.8. Generowanie kodu z OAS  
12.9. Refaktor faz 01–04 „przy okazji” (poza niezbędnym wiringiem Client)

---

## Definition of Done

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

- [ ] 3 metody resource + hydracja + FakeHttpClient (tabela §10)  
- [ ] OpenAPI: 3 paths Organizations + schemas; `$ref` resolvują się  
- [ ] coverage `implementedCount=3`; 3× `sdkStatus=implemented`  
- [ ] lock: sha aktualny + `implementedCount=3`; `operationsCount=37`  
- [ ] `ShipXClient::organizations()`  
- [ ] README snippet Phase 05  
- [ ] Brak OrganizationContext / write endpoints / zmian spoza manifestu  

## Kryteria odbioru (review)

1. Czy faza 06 może skopiować wzorzec Resource (ctor, decodeObject, ApiResponse, Fake test helper) bez refaktoru Client?  
2. Czy lista org czyta `items` (nie root array)?  
3. Czy literówka `operationId` w OAS pada na `contract-check` (D53)?  
4. Czy `implementedCount` w lock i coverage są zsynchronizowane?  
5. Czy schemas nie wpadły z powrotem pod `components.headers`?

## Handoff → faza 06

- Wzorzec Resource ustalony  
- `OrganizationId` + `Organization::$services` = input do create shipment  
- Create/list shipments biorą `OrganizationId` per method (bez Context)  
- Coverage → **6/37** po 06 (3 org + 3 shipment CRUD/list)  

→ [phase-06-shipments-simplified.md](phase-06-shipments-simplified.md)

## Szacunek

- Modele + hydrator + resource + testy: **½–1 dnia**  
- + OpenAPI/coverage/README/bramka: **łącznie ~1 dzień**

Nie wciągać create shipment do tej fazy.
