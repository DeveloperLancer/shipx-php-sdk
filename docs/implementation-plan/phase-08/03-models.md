# Faza 08 — Modele

## 1. Tracking (`Model\Tracking\`)

### 1.1. `Tracking`

| Property | JSON | Typ |
|---|---|---|
| `trackingNumber` | `tracking_number` | `TrackingNumber` |
| `type` | `type` | `?Service` (lub `?string` jeśli nie-service; preferuj `Service`) |
| `service` | `service` | `?Service` |
| `status` | `status` | `?ShipmentStatus` |
| `customAttributes` | `custom_attributes` | `?TrackingCustomAttributes` |
| `trackingDetails` | `tracking_details` | `list<TrackingDetail>` |
| `expectedFlow` | `expected_flow` | patrz D189 |
| `createdAt` / `updatedAt` | | `?DateTimeImmutable` |

### 1.2. `TrackingDetail`

- `ShipmentStatus $status`  
- `?string $originStatus`  
- `?string $agency`  
- `?string $location` (jeśli obecne w fixture)  
- `?DateTimeImmutable $datetime`  

Kolejność API: malejąco (najnowszy pierwszy) — **nie** sortuj ponownie.

### 1.3. `TrackingCustomAttributes`

- `?string $size`  
- `?PointName $targetMachineId`  
- `?PointName $dropoffMachineId`  
- `?MachineDetail $targetMachineDetail`  
- `?MachineDetail $dropoffMachineDetail`  

### 1.4. `MachineDetail`

Cienki model: znane pola z fixture jako nullable string/scalar; unknown keys ignoruj. Jeśli fixture ma tylko opaque object — hydratuj minimalnie (`?string $name`, `?string $type`, …) bez over-modeling.

### 1.5. `TrackingServiceHistory`

Pola wg fixture docs (np. `?string $href`, `?DateTimeImmutable $updatedAt`, opcjonalnie lista zmian / `last_service`). Null-tolerancja; nie wymuszaj pełnego schematu bez fixture.

## 2. Statuses (`Model\Status\`)

```php
final class StatusDefinition
{
    public function __construct(
        public readonly ShipmentStatus $name,
        public readonly string $title,
        public readonly string $description,
    ) {}
}
```

## 3. Services catalog (`Model\Service\` — **nie** mylić z `Model\Service` ExtensibleEnum)

Namespace: `DevLancer\ShipX\Model\ServiceCatalog\` **albo** `Model\Catalog\` — uniknij kolizji z klasą `Service`.

**Locked:** `Model\ServiceCatalog\ServiceDefinition` + `AdditionalServiceDefinition`.

```php
final class ServiceDefinition
{
    public function __construct(
        public readonly Service $id,
        public readonly string $name,
        public readonly string $description,
        /** @param list<AdditionalServiceDefinition> $additionalServices */
        public readonly array $additionalServices = [],
    ) {}
}

final class AdditionalServiceDefinition
{
    public function __construct(
        public readonly string $id, // insurance, cod, sms, …
        public readonly string $name,
        public readonly string $description,
    ) {}
}
```

README: katalog `/v1/services` ≠ `organization.services` (uprawnienia tokena) ≠ `additional_services` przy create shipment (`sms`/`email`/`saturday`).

## 4. Request options

```php
final class StatusListOptions
{
    public function __construct(
        public readonly ?string $lang = null,       // pl_PL | en_GB
        public readonly ?Service $shipmentType = null,
    ) {}

    /** @return array<string, scalar|null> */
    public function toQuery(): array;
}
```

Walidacja `lang` lokalnie (jak Accept-Language w org/shipments).
