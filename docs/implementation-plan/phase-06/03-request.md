# Faza 06 — Request DTO

Namespace: `DevLancer\ShipX\Request\…`

## 1. `CreateShipmentRequest` (`RequestDtoInterface`)

```php
final class CreateShipmentRequest implements RequestDtoInterface
{
    /**
     * @param list<ParcelInput> $parcels
     * @param list<string>      $additionalServices
     */
    public function __construct(
        public readonly Service $service,
        public readonly array $parcels,
        public readonly ?PeerInput $receiver = null,
        public readonly ?PeerInput $sender = null,
        public readonly ?CustomAttributesInput $customAttributes = null,
        public readonly ?Money $cod = null,
        public readonly ?Money $insurance = null,
        public readonly ?string $reference = null,
        public readonly ?string $comments = null,
        public readonly array $additionalServices = [],
        public readonly bool $isReturn = false,
        public readonly ?bool $onlyChoiceOfOffer = null,
        public readonly ?string $mpk = null,
        public readonly ?bool $endOfWeekCollection = null,
        public readonly ?string $externalCustomerId = null,
    ) {
        // D117 validation
    }
}
```

### 1.1. Walidacja konstruktora (D117)

| Reguła | Exception |
|---|---|
| `parcels === []` | `InvalidRequestException` |
| `!$isReturn && $receiver === null` | `InvalidRequestException` |
| `reference` / `comments` jeśli string: długość 3–100 | zalecane; jeśli uciążliwe — odłóż i zostaw API |

**Nie** walidować: phone/email regex, insurance ≥ COD, target_point vs service.

### 1.2. `jsonSerialize`

Snake_case keys; pomijaj `null`; pomijaj puste `additional_services`;  
`parcels` → **zawsze** JSON array obiektów;  
`service` → `(string) $service`;  
Money → `jsonSerialize()` (amount number);  
nested `PeerInput` / `CustomAttributesInput` / `ParcelInput` przez normalizer (JsonSerializable).

---

## 2. `ParcelInput` (`RequestDtoInterface`)

Dwa warianty (mutually exclusive):

**A — template**

- `?string $id` (client validation id)
- `ParcelTemplate $template`

**B — dimensions**

- `?string $id`
- `DimensionsInput $dimensions`
- `WeightInput $weight`
- `?bool $isNonStandard`

Walidacja: dokładnie jeden wariant (template **xor** dimensions+weight) → inaczej `InvalidRequestException`.

### 2.1. `DimensionsInput`

`string $length`, `$width`, `$height`, `string $unit = 'mm'`  
JSON: liczby jako stringi jak w docs (`"80"`, …) **albo** number — preferuj stringi w serialize dla zgodności z przykładami ShipX.

### 2.2. `WeightInput`

`string $amount`, `string $unit = 'kg'`.

---

## 3. `CustomAttributesInput` (`RequestDtoInterface`)

```php
public function __construct(
    public readonly ?PointName $targetPoint = null,
    public readonly ?PointName $dropoffPoint = null,
    public readonly ?SendingMethod $sendingMethod = null,
) {}
```

JSON: `target_point`, `dropoff_point`, `sending_method` (string values).  
Nie auto-zmieniać `service` przy POP.

---

## 4. `ShipmentListOptions`

Immutable:

| PHP | Query | Uwagi |
|---|---|---|
| `?Page $page` | `page`, `per_page` | null = brak (jak D101) |
| `?ShipmentStatus $status` | `status` | MVP jeden status (D131) |
| `?TrackingNumber $trackingNumber` | `tracking_number` | |
| `?Service $service` | `service` | |
| `?string $reference` | `reference` | |
| `?ShipmentId $id` | `id` | jeśli API filtruje |
| `?string $acceptLanguage` | header | opcjonalnie, te same wartości co org |

`toQuery(): array` — null pomijane (scalar/string via `(string) VO`).

Sort / multi-status / zakres dat → faza 11.

---

## 5. RequestNormalizer

Już obsługuje nested JsonSerializable / Money / ExtensibleEnum / IntId.  
Upewnij się, że `Service` / `SendingMethod` / `ParcelTemplate` / `PointName` serializują się jako string (ExtensibleEnum / Stringable już w normalizerze).

Jeśli brakuje przypadku — dopisz w 06 (nie przebudowuj całego normalizera).
