# Faza 07 — Request / options

## 1. `LabelDownloadOptions`

```php
final class LabelDownloadOptions
{
    public function __construct(
        public readonly LabelFormat $format = /* LabelFormat::pdf() — uwaga: default expression */,
        public readonly ?LabelType $type = null,
    ) {}
}
```

PHP 8.1: default object w signature wymaga ostrożności — wzorzec jak w innych options:

```php
public function __construct(
    public readonly ?LabelFormat $format = null,
    public readonly ?LabelType $type = null,
) {
    $this->format = $format ?? LabelFormat::pdf();
}
```

Albo property bez default w signature + normalizacja w resource gdy `options === null` → `new LabelDownloadOptions()`.

**Rekomendacja:** `options === null` → format pdf, type null; konstruktor options wymaga `LabelFormat $format` (domyślny w resource).

```php
final class LabelDownloadOptions
{
    public function __construct(
        public readonly LabelFormat $format = new /* NIE — PHP 8.1 nie ma new w default */,
    )
}
```

Najczystsze dla 8.1:

```php
final class LabelDownloadOptions
{
    public readonly LabelFormat $format;

    public function __construct(
        ?LabelFormat $format = null,
        public readonly ?LabelType $type = null,
    ) {
        $this->format = $format ?? LabelFormat::pdf();
    }
}
```

## 2. Query (single + bulk GET)

| Param | Źródło | Gdy null |
|---|---|---|
| `format` | `$options->format->toWire()` | zawsze wysyłaj (default pdf) |
| `type` | `$options->type?->toWire()` | **pomiń** |
| `shipment_ids` | list int z `ShipmentId` | tylko bulk GET |

## 3. Bulk POST body — `LabelBulkDownloadRequest`

`RequestDtoInterface`:

```php
final class LabelBulkDownloadRequest implements RequestDtoInterface
{
    /** @param list<ShipmentId> $shipmentIds */
    public function __construct(
        public readonly LabelFormat $format,
        public readonly array $shipmentIds,
        public readonly ?LabelType $type = null,
    ) {
        RequestValidator::nonEmptyList($this->shipmentIds, 'LabelBulkDownloadRequest.shipmentIds');
        RequestValidator::itemLimit($this->shipmentIds, 100, 'LabelBulkDownloadRequest.shipmentIds');
    }

    public function jsonSerialize(): array
    {
        // format wire; shipment_ids as list<int>; type omitted when null
    }
}
```

Walidacja ids **także** w `LabelsResource::downloadMany` przed GET (ten sam limit), żeby nie duplikować logiki — **albo** prywatny helper `assertShipmentIds(array $ids): list<int>`.

## 4. Single — brak body

Tylko path + query.
