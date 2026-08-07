# Faza 04 — Wspólne modele, Value Objects, paginacja

## Cel

Położyć **współdzielone building blocks** modeli (VO, Address, Money, Peer, paginacja, ExtensibleEnum, hydratory common) — zanim powstaną Resource’y domenowe (05+).

Bez Organizations/Shipments DTO pełnych. Bez nowych `operationId` w `operations.json`.

---

## Analiza (co było słabe w poprzedniej wersji)

| Problem | Skutek | Poprawka |
|---|---|---|
| Money: „string\|float\|Decimal — decyzja” | Blokada | **D70**: amount jako znormalizowany `string` decimal (jak VH); hydracja z JSON number/string |
| Identifier: „jak VH lub osobne” bez wyboru | Niejasność int vs string IDs | **D71–D72**: `IntId` dla int > 0; string VO osobno (TrackingNumber, PointName) |
| Exception przy złym VO: Configuration vs InvalidRequest | Chaos | **D73**: request-side → `InvalidRequestException`; response-side → `ResponseMappingException` |
| ExtensibleEnum „rozważyć” | Może wypaść | **D74**: baza + `CountryCode` w 04; Service/Status w późniejszych fazach |
| `RequestDtoInterface` już w fazie 02 | Duplikacja | Nie tworzyć drugi raz; tylko używać / rozszerzyć |
| OptionalValue / PATCH | Scope creep | **Out** z 04 (PUT shipment = faza 11) |
| Brak manifestu plików / kolejności / twardego DoD | Słabsze niż 01–03 | Uzupełnione |
| „Przebudować operations manifest” | Hałas — ops count ma zostać 37 | Tylko OAS components + bump **lock sha**; operations.json bez zmian |
| Brak jasnego podziału Request vs Response Address | Mylące API | `Address` (response) vs `AddressInput` (request) |

---

## Decyzje zamknięte (faza 04)

| # | Decyzja | Wartość |
|---|---|---|
| D70 | Money.amount | Znormalizowany **string** `"12.50"` (2 miejsca po przecinku); **nie** `float` w publicznym API |
| D71 | Int IDs | `abstract class IntId` + `OrganizationId`, `ShipmentId`, `DispatchOrderId`, `OfferId`, `MpkId`, `BatchId` — `int $value` gdzie `value >= 1` |
| D72 | String IDs / kody | `TrackingNumber`, `PointName` — niepuste stringi; bez twardej regex długości (docs bywają różne) |
| D73 | Błędy walidacji VO (request) | `InvalidRequestException` (dodać w 04 jeśli brak w 02) — pole + message; **nie** ConfigurationException |
| D74 | ExtensibleEnum | Tak; w 04: baza + `CountryCode` (znane: min. `PL`; inne passthrough) |
| D75 | Datetime w response | Zawsze `DateTimeImmutable`; helper `DateTimeParser::parse(string): DateTimeImmutable` |
| D76 | Datetime timezone | Zachować offset z API (nie forcować UTC w VO); dokumentacja: konsument wie, że to offset datetime |
| D77 | Peer | Jeden typ `Peer` (sender/receiver); nie duplikować Sender/Receiver class |
| D78 | Address | `Address` (response, z `?int $id`) + `AddressInput` (request, `RequestDtoInterface`, bez id) |
| D79 | Money request | `Money` VO używane też w request (jsonSerialize → `{amount: number\|string, currency}`) — amount w JSON jako **number** jeśli API oczekuje number: serializuj ` (float) ` ostrożnie **albo** string — **D79a**: w JSON request wysyłaj `amount` jako **number** (JSON float) z wartości sparsowanej z string VO, currency string; response hydracja akceptuje number\|string |
| D80 | Paginacja | `Pagination\Page` (page, perPage) + `Pagination\PageResult<T>` (href?, count, page, perPage, items, ?totalPages) |
| D81 | Query helper | `Page::toQuery(): array` → `page`, `per_page` |
| D82 | OptionalValue | **Nie** w 04 |
| D83 | RequestValidator pełny | Minimalny helper length/required OK; pełna walidacja shipment = faza 06 |
| D84 | operations.json | **Bez zmian** (nadal 37) |
| D85 | Public API resources | Żadne `array<string,mixed>` jako return type resource — tylko DTO/`PageResult` (egzekwować od 05; w 04 wzorzec hydratorów) |
| D86 | Namespace layout | `ValueObject\`, `Model\Common\`, `Model\` (ExtensibleEnum, markers), `Pagination\`, `Internal\` hydrators |

---

## Wejście

- Fazy 01–03 zamknięte (`contract-check`, OAS skeleton, `RequestDtoInterface` + `RequestNormalizer` z 02)
- Knowledge-base: Address, MoneyData, Peer, collections
- Handoff 03: OAS gotowe na common schemas

## Wyjście

- VO + common DTO + paginacja + ExtensibleEnum + DateTimeParser + Common hydrator
- Unit testy
- OAS `components.schemas` zaktualizowane + `contract-lock` sha bump
- `composer quality` + `phpstan:max` zielone

---

## Kolejność wykonania

1. `InvalidRequestException` (jeśli brak) + ewentualnie doprecyzowanie `ErrorDetail` reuse  
2. `IntId` + konkretne ID VO + testy  
3. `TrackingNumber`, `PointName` + testy  
4. `Currency` / `CountryCode` (ExtensibleEnum) + `ExtensibleEnum` baza  
5. `Money` + hydracja/normalizacja + testy  
6. `DateTimeParser` + testy  
7. `Address` / `AddressInput` + testy  
8. `Peer` (+ opcjonalnie `PeerInput`) + testy  
9. `Page` / `PageResult` + hydracja kolekcji + testy  
10. `ResponseDtoInterface` marker  
11. `Internal\CommonResponseHydrator` (money, address, peer, datetime, page meta)  
12. Rozszerzyć `RequestNormalizer` pod nested Input DTO  
13. OpenAPI schemas + lock sha  
14. Bramka DoD  

---

## 1. IntId i identyfikatory

### 1.1. `ValueObject\IntId` (abstract)

- `final` subclasses; `readonly int $value`  
- konstruktor: `$value >= 1` inaczej `InvalidRequestException`  
- `fromInt(int): static`, `equals`, `__toString()` → `(string) $value`  
- Użycie w path: `(string) $id` / `$id->value`

### 1.2. Subklasy w 04

`OrganizationId`, `ShipmentId`, `DispatchOrderId`, `OfferId`, `BatchId`, `MpkId`

(Nie dodawać Point jako int — Point name jest string.)

### 1.3. String VO

| Klasa | Reguła |
|---|---|
| `TrackingNumber` | niepusty, trim; max długość rozsądna (np. 64) |
| `PointName` | niepusty; pozwala `KRA012`, `POP-WAW364`, `KRA02APP` |

---

## 2. Money

### 2.1. Model

```php
final class Money {
  public readonly string $amount;   // "12.50"
  public readonly string $currency; // "PLN" (lub Currency enum extensible)
}
```

### 2.2. Fabryki

- `Money::fromDecimalString(string $amount, string $currency = 'PLN')` — walidacja regex jak VH (max 2 miejsca po przecinku)  
- `Money::fromApi(mixed $amount, ?string $currency): self` — akceptuje int|float|string|numeric-string z JSON  

### 2.3. Serializacja request

- `jsonSerialize(): array{amount: float|int, currency: string}` **albo** amount jako string — **locked D79a**: wolimy zgodność z przykładami ShipX (`"amount": 12.5`) → serializuj **number** (po walidacji ze stringa, przez minor units / bcmath-free: `(float)` tylko po walidacji formatu — udokumentować ryzyko; lepsze: trzymać minor units int i dzielić).  

**D79b (preferowane):** wewnętrznie `int $minorUnits` + currency; publiczny `amount(): string` / `amountAsFloat(): float` do JSON; konstruktor z decimal string. Unika float w storage.

Uproszczenie akceptowalne w 04 jeśli czas: string amount + jsonSerialize rzuca `(float) $amount` po walidacji regex — z komentarzem PHPDoc. **Minimum DoD:** brak surowego `float` jako jedynego storage bez walidacji.

### 2.4. COD ≤ insurance

Nie walidować w Money; faza 06 / aplikacja.

---

## 3. Address

### 3.1. `Model\Common\Address` (response)

Pola (nullable gdzie API nulluje):

- `?int $id`
- `?string $street`, `$buildingNumber`, `$line1`, `$line2`, `$city`, `$postCode`, `$countryCode`

Preferowane street+building_number; line1/line2 legacy (docs).

### 3.2. `Model\Common\AddressInput` (request)

- Bez `id`  
- `RequestDtoInterface`  
- jsonSerialize snake_case keys: `street`, `building_number`, `city`, `post_code`, `country_code`, opcjonalnie line1/line2  

### 3.3. Hydracja

`CommonResponseHydrator::address(?array): ?Address`

---

## 4. Peer

### 4.1. `Model\Common\Peer` (response)

`?int $id`, `?string $name`, `$companyName`, `$firstName`, `$lastName`, `$email`, `$phone`, `?Address $address`

### 4.2. `Model\Common\PeerInput` (request)

To samo bez id; zagnieżdżony `?AddressInput`; `RequestDtoInterface`.

Walidacja wymagalności email/phone/address per service — **nie** w 04.

---

## 5. Datetime

### 5.1. `Internal\DateTimeParser` lub `ValueObject` helper

- `parse(string $value): DateTimeImmutable`  
- Invalid → `ResponseMappingException`  
- Nie opakowywać w custom UtcDateTime klasę (chyba że bardzo chcesz jak VH) — **D75**: goły `DateTimeImmutable` w DTO  

### 5.2. Testy

Przykłady z docs z offsetem `+02:00` / `+01:00`.

---

## 6. Paginacja

### 6.1. `Pagination\Page`

- `int $page` (>=1), `int $perPage` (>=1, max opcjonalnie bez twardego limitu w 04; Points max 500 egzekwować w 09)  
- `toQuery(): array{page: int, per_page: int}`

### 6.2. `Pagination\PageResult<T>`

```php
/**
 * @template T
 */
final class PageResult {
  /** @param list<T> $items */
  public function __construct(
    public readonly array $items,
    public readonly int $count,
    public readonly int $page,
    public readonly int $perPage,
    public readonly ?string $href = null,
    public readonly ?int $totalPages = null,
  ) {}
}
```

### 6.3. Hydracja meta

`CommonResponseHydrator::pageMeta(array $payload): ...` z kluczy `href`, `count`, `page`, `per_page`, `total_pages`.

Items hydruje caller (resource).

---

## 7. ExtensibleEnum

Jak VH:

- `fromString`, `isKnown()`, `knownValues(): list<string>`, `__toString()`  
- Nieznana wartość **nie** rzuca przy hydracji response  

W 04:

- `CountryCode` — known min. `PL` (można dodać kilka EU z FAQ telefonów — nieobowiązkowe)

**Nie** w 04: pełny `ShipmentStatus`, `ServiceId` (fazy 06/08) — tylko baza gotowa do użycia.

---

## 8. Markery

- `RequestDtoInterface` — już z fazy 02  
- `ResponseDtoInterface` — pusty marker dla response DTO  
- Bez `OptionalValue`

---

## 9. Serialization / Internal

### 9.1. `RequestNormalizer`

- Rekurencyjnie: `JsonSerializable`, array, list  
- Nested `AddressInput` / `PeerInput` / `Money`

### 9.2. `Internal\CommonResponseHydrator`

Statyczne metody: `money`, `address`, `peer`, `dateTime`, `pageMeta`  
Przy złym kształcie → `ResponseMappingException` z path (`$.cod.amount`).

### 9.3. Snake_case

Hydracja czyta snake_case z JSON; publiczne properties DTO = camelCase (jak typowe SDK / VH style).

---

## 10. OpenAPI update (bez nowych operations)

Dodać do `components.schemas`:

- `Money`
- `Address`, `AddressInput`
- `Peer`, `PeerInput`
- `PaginatedMeta` (już częściowo w 03 — uzupełnij `total_pages`)
- Parameters `Page` / `PerPage` jeśli niekompletne w 03

Potem: przelicz sha256 → update `contract-lock.json`.  
`operations.json` / coverage counts **bez zmian**.

---

## 11. Manifest plików

```
src/Exception/InvalidRequestException.php          # jeśli brak
src/ValueObject/IntId.php
src/ValueObject/OrganizationId.php
src/ValueObject/ShipmentId.php
src/ValueObject/DispatchOrderId.php
src/ValueObject/OfferId.php
src/ValueObject/BatchId.php
src/ValueObject/MpkId.php
src/ValueObject/TrackingNumber.php
src/ValueObject/PointName.php
src/ValueObject/Money.php
src/Model/ExtensibleEnum.php
src/Model/CountryCode.php
src/Model/ResponseDtoInterface.php
src/Model/Common/Address.php
src/Model/Common/AddressInput.php
src/Model/Common/Peer.php
src/Model/Common/PeerInput.php
src/Pagination/Page.php
src/Pagination/PageResult.php
src/Internal/DateTimeParser.php
src/Internal/CommonResponseHydrator.php
# RequestDtoInterface, RequestNormalizer — rozszerzenie istniejących

tests/Unit/ValueObject/...
tests/Unit/Model/...
tests/Unit/Pagination/...
tests/Unit/Internal/CommonResponseHydratorTest.php
tests/Unit/Internal/DateTimeParserTest.php
tests/Fixture/Common/address.json
tests/Fixture/Common/peer.json
tests/Fixture/Common/money.json
tests/Fixture/Common/paginated_meta.json

openapi/openapi.yaml          # + schemas
resources/contract/contract-lock.json  # sha bump only
```

---

## 12. Testy (minimum)

12.1. IntId: 0, -1 reject; 1 OK  
12.2. Money: `"12.5"` → `"12.50"`; invalid `"12.555"` reject; fromApi float `12.5`  
12.3. Address/Peer hydracja z fixture docs  
12.4. DateTimeParser offset  
12.5. PageResult list check; Page::toQuery  
12.6. CountryCode unknown value `isKnown()===false`  
12.7. RequestNormalizer nested PeerInput  

---

## 13. Czego świadomie NIE robić

13.1. `OrganizationsResource` / pełny `Organization` DTO (może cienki stub **nie** — czekaj na 05)  
13.2. `Shipment`, `Offer`, `Parcel` pełne modele  
13.3. `Point` pełny model (09)  
13.4. Zmiana `operationsCount`  
13.5. Geowidget / cache  
13.6. RequestValidator shipment-level  
13.7. OptionalValue / PATCH semantics  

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

- [ ] IntId + string VO + Money + Address/AddressInput + Peer/PeerInput  
- [ ] Page + PageResult + DateTimeParser + ExtensibleEnum + CountryCode  
- [ ] CommonResponseHydrator + testy Unit  
- [ ] OAS schemas dodane; lock sha zaktualizowany; operations nadal 37  
- [ ] Brak Resource domenowych w `src/Resource`  
- [ ] `InvalidRequestException` używane przy złym input VO  

## Kryteria odbioru (review)

- Czy faza 05 może zhydratować Organization.address przez `CommonResponseHydrator::address` bez kopiowania?
- Czy create shipment w 06 może złożyć `PeerInput` + `Money` bez float w konstruktorze publicznym?
- Czy `PageResult` jest `@template T` i przechodzi phpstan level 9?

## Handoff → faza 05

Faza 05 używa:

- `OrganizationId`
- `Address`, `DateTimeParser` (`ContactPerson` to cienki DTO lokalny w 05 — nie pełny Peer)
- `Page` / `PageResult` dla listy organizacji
- `CommonResponseHydrator`
- OAS: dodać pathy Organizations (pierwsze niepuste paths) + coverage

→ [phase-05-organizations.md](phase-05-organizations.md)

## Szacunek

- Happy path building blocks: **1 dzień**  
- Money minor-units + staranne testy + OAS: **1,5–2 dni**

Nie wciągać Organizations resource do tej fazy.
