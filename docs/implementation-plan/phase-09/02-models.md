# Faza 09 — Modele

Namespace: `DevLancer\ShipX\Model\Point\`.

## 1. `GeoPoint`

```php
final class GeoPoint
{
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
    ) {}
}
```

JSON location: mapuj `lat`/`lng` (i ewentualnie `latitude`/`longitude` jeśli fixture ma).

## 2. `Point` — core (obowiązkowa solidna hydracja)

| Property | JSON | Typ |
|---|---|---|
| `name` | `name` | `PointName` (**required**) |
| `href` | `href` | `?string` |
| `displayName` | `display_name` | `?string` |
| `type` | `type` | `list<string>` (array lub single string → list) |
| `status` | `status` | `?string` (opcjonalnie ExtensibleEnum później; MVP string) |
| `location` | `location` | `?GeoPoint` |
| `locationType` | `location_type` | `?string` |
| `locationDescription` | `location_description` | `?string` |
| `distance` | `distance` | `?float` (gdy relative_*) |
| `openingHours` | `opening_hours` | `?string` (structured → faza późniejsza jeśli trzeba) |
| `address` | `address` | `?Address` **lub** `?PointAddress` jeśli kształt ≠ Common |
| `addressDetails` | `address_details` | `?string` lub cienkie DTO jeśli object |
| `functions` | `functions` | `list<string>` |
| `paymentAvailable` | `payment_available` | `?bool` |
| `location247` | `location_247` | `?bool` |
| `isNext` | `is_next` | `?bool` |
| `partnerId` | `partner_id` | `?int` |
| `imageUrl` | `image_url` | `?string` |

**Locked:** jeśli Common `Address` nie pasuje 1:1 do Points address → `PointAddress` z polami z fixture (street, building_number, city, post_code, …).

## 3. Extended (best-effort, nie blokuje DoD)

`phoneNumber`, `paymentPointDescr`, `paymentType`, `virtual`, `easyAccessZone`, `physicalTypeMapped`, `physicalTypeDescription`, `supportedLockerTemperatures` (`list<string|int>`), `agency`, `apmDoubled`, `airIndexLevel`, `recommendedLowInterestBoxMachinesList`, `operatingHoursExtended`, …

Reguła: dodaj 2–4 z fixture `KRA02APP` jeśli trywialne; resztę ignore unknown.

## 4. Tolerancja

- `type` jako string → `[string]`  
- Nieznane klucze → ignore  
- Brak publicznego `array<string,mixed>` w return Resource  
