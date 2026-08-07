# Faza 10 — Request DTO

Namespace: `DevLancer\ShipX\Request\`.

## 1. `CreateDispatchOrderRequest` (`RequestDtoInterface`)

```php
final class CreateDispatchOrderRequest implements RequestDtoInterface
{
    /**
     * @param list<ShipmentId>|array<int, ShipmentId> $shipments
     */
    public function __construct(
        public readonly array $shipments,
        public readonly AddressInput $address,
        public readonly string $name,
        public readonly string $phone,
        public readonly ?string $email = null,
        public readonly ?string $comment = null,
        public readonly ?string $officeHours = null,
    ) {
        // D231
    }
}
```

### 1.1. Walidacja lokalna (D231)

| Reguła | Exception |
|---|---|
| `shipments === []` lub nie-list | `InvalidRequestException` |
| elementy nie są `ShipmentId` | `InvalidRequestException` (opcjonalnie soft — preferuj typehint + list check) |
| `name` / `phone` po trim puste | `InvalidRequestException` |

**Nie** walidować: confirmed, insurance, carrier mix, regex phone/email.

### 1.2. `jsonSerialize` (D222)

Snake_case; pomijaj `null`.

```php
'shipments' => array_map(static fn (ShipmentId $id): int => $id->value, $this->shipments),
'address' => $this->address, // nested via normalizer
'name' => $this->name,
'phone' => $this->phone,
'email' => ...,
'comment' => ...,
'office_hours' => $this->officeHours,
```

**Krytyczne:** nie wrzucaj surowych `ShipmentId` do listy bez `->value` — `RequestNormalizer` zamieniłby `IntId` na **string**. Wzorzec: `LabelBulkDownloadRequest`.

KB pokazuje `["1","2"]` (string) — ShipX zwykle akceptuje int; SDK spójnie wysyła **int[]**.

---

## 2. `DispatchOrderCommentRequest` (`RequestDtoInterface`)

```php
final class DispatchOrderCommentRequest implements RequestDtoInterface
{
    public function __construct(public readonly string $comment)
    {
        RequestValidator::nonEmptyString($this->comment, 'DispatchOrderCommentRequest.comment');
    }

    public function jsonSerialize(): array
    {
        return ['comment' => $this->comment];
    }
}
```

Resource może przyjąć `string $comment` i opakować w request — OK (wygodniejsze API). Preferuj publiczne metody ze `string`; wewnętrznie DTO dla `executeDto`.

---

## 3. `DispatchOrderListOptions`

```php
final class DispatchOrderListOptions
{
    /**
     * @param DispatchOrderStatus|string|list<DispatchOrderStatus|string>|null $status
     */
    public function __construct(
        public readonly ?Page $page = null,
        public readonly DispatchOrderStatus|string|array|null $status = null,
        public readonly ?TrackingNumber $trackingNumber = null,
    ) {}
}
```

### 3.1. `toQuery()`

| Param | Wire |
|---|---|
| `page` / `per_page` | z `Page::toQuery()` |
| `status` | single value **lub** comma-joined (`new,sent`) — jak Points multi (D230) |
| `tracking_number` | `(string) TrackingNumber` |

Null / puste → pomiń (Executor filtruje null).

Status wire = lowercase wartość enum (`new` / `sent`), nie PHP case.

---

## 4. Dokumentacja (PHPDoc / README — nie kod)

Przy create:

- Przesyłki: status **`confirmed`**, nieprzypisane do innego DO  
- Jedna kategoria: wszystkie locker **albo** wszystkie courier  
- `sending_method=dispatch_order` przy create shipment (faza 06)  
- Literówki w adresie mogą utworzyć nowy DispatchPoint po stronie InPost  
- Async: `external_id` może dojść później (D225)  
