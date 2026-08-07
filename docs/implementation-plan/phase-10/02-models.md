# Faza 10 — Modele

Namespace: `DevLancer\ShipX\Model\DispatchOrder\`.

## 1. `DispatchOrderStatus` (ExtensibleEnum)

Known values (wire lowercase): `new`, `sent`.

```php
final class DispatchOrderStatus extends ExtensibleEnum
{
    public static function knownValues(): array
    {
        return ['new', 'sent'];
    }
}
```

Nieznane wartości z API → passthrough (nie rzucaj).

## 2. `DispatchOrderShipmentRef`

Cienka referencja zagnieżdżona w DO (nie pełny `Shipment`).

| Property | JSON | Typ |
|---|---|---|
| `id` | `id` | `ShipmentId` (**required** jeśli obiekt) |
| `href` | `href` | `?string` |
| `trackingNumber` | `tracking_number` | `?TrackingNumber` |

Jeśli API zwraca gołe ID (int/string) w liście — zmapuj na ref z samym `id`.

## 3. `DispatchOrderComment`

| Property | JSON | Typ |
|---|---|---|
| `id` | `id` | `?int` |
| `comment` | `comment` | `string` |
| `createdAt` | `created_at` | `?DateTimeImmutable` |

## 4. `DispatchOrder`

| Property | JSON | Typ |
|---|---|---|
| `id` | `id` | `DispatchOrderId` (**required**) |
| `href` | `href` | `?string` |
| `status` | `status` | `DispatchOrderStatus` (**required**) |
| `externalId` | `external_id` | `?string` (null OK zaraz po create — D225) |
| `price` | `price` | `?Money` (debit → często null — D235) |
| `address` | `address` | `?Address` |
| `shipments` | `shipments` | `list<DispatchOrderShipmentRef>` |
| `comments` | `comments` | `list<DispatchOrderComment>` |
| `statuses` | `statuses` | best-effort (D241) — np. `list<string>` lub cienkie DTO; puste OK |
| `createdAt` / `updatedAt` | `created_at` / `updated_at` | `?DateTimeImmutable` |

Opcjonalnie (best-effort z fixture, nie blokuje DoD): `name`, `phone`, `email`, `officeHours`, `comment` (top-level string).

## 5. Tolerancja hydracji

- Nieznane klucze → ignore  
- `shipments` / `comments` brak lub null → `[]`  
- `external_id` null → OK  
- `price` null → OK  
- Brak publicznego `array<string,mixed>` w return Resource  
