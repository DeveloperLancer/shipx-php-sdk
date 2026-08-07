# Faza 11 — Request DTO

Namespace: `DevLancer\ShipX\Request\`.

## 1. `CreateShipmentRequest` (zmiana D252)

- `Service $service` → `?Service $service = null`.  
- Walidacja: **bez** wymogu service.  
- `jsonSerialize`: pomijaj `service` gdy null (offer mode).  
- Breaking dla named-arg order? `service` było pierwszym arg — zmiana na nullable z default **zachowuje** wywołania `new CreateShipmentRequest(service: $s, parcels: …)`. Wywołania pozycyjne z samym parcels nadal OK jeśli service ma default null — **uwaga**: wcześniej service było wymagane pozycyjnie jako 1. arg; testy/examples używają named — OK.

Backward-compat note w README: offer mode = omit service.

## 2. `UpdateShipmentRequest` (`RequestDtoInterface`)

Pola jak create, **wszystkie opcjonalne** (partial PUT). Minimum: pozwól na „prawie pusty” body do regeneracji ofert (docs).

Walidacja lokalna: jeśli podano `parcels`, non-empty list; poza tym nie over-validate.

Serialize: snake_case, pomijaj null.

## 3. `SelectOfferRequest`

```php
final class SelectOfferRequest implements RequestDtoInterface
{
    public function __construct(public readonly OfferId $offerId) {}

    public function jsonSerialize(): array
    {
        return ['offer_id' => $this->offerId->value]; // int, nie string
    }
}
```

## 4. `BuyShipmentRequest` (opcjonalny)

Jeśli API wymaga pustego `{}` — albo `executeJson('POST', $path, [])`, albo pusty DTO. Prefer `executeJson` bez zbędnej klasy, chyba że docs mają pola.

## 5. `SelectOffersBulkRequest`

```php
/** @param list<ShipmentOfferSelection> $selections */
final class SelectOffersBulkRequest implements RequestDtoInterface { ... }

final class ShipmentOfferSelection implements RequestDtoInterface
{
    public function __construct(
        public readonly ShipmentId $shipmentId,
        public readonly OfferId $offerId,
    ) {}
    // json: shipment_id, offer_id as int
}
```

Root JSON: **ustalić na docs** — często `{ "shipments": [ { "id": …, "offer_id": … } ] }` lub płaska lista. Fixture-first (**D260**).

## 6. `BulkBuyShipmentsRequest`

```php
/** @param list<ShipmentId> $shipmentIds */
// json: shipment_ids as int[]  OR shipments: [...] — fixture-first (D261)
```

Limit lokalny: jak labels, **max 100** jeśli docs mówią; inaczej non-empty only.

## 7. `CreateBatchRequest`

**D265 — fixture-first.** Dwie hipotezy (wybrać jedną po docs):

**A.** `shipments: list<CreateShipmentRequest>` (embedded creates)  
**B.** `shipments: list<ShipmentId>`  

Nie implementuj obu. PHPDoc + example zgodne z wybraną.

## 8. Printout options

Reuse / cienkie `DispatchOrderPrintoutOptions` z formatem (pdf default) jak `LabelDownloadOptions`. Bulk: `list<DispatchOrderId>` → query `dispatch_order_ids[]=` (**D268**, potwierdź nazwę parametru w docs).
