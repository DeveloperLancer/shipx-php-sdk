# Faza 11 — Modele

## 1. Offer mode vs simplified (create)

Istniejący `CreateShipmentRequest`:

```php
public function __construct(
    public readonly ?Service $service = null, // D252: było required Service
    public readonly array $parcels,
    // ... reszta bez zmian
) {
    // simplified: service !== null
    // offer mode: service === null
}
```

**Nie** twórz osobnego `CreateShipmentOfferModeRequest`, chyba że walidacja XOR stanie się nieczytelna — wtedy cienki alias/factory OK.

PHPDoc na `ShipmentsResource::create`:

- Z `service` → simplified (API kupuje/wybiera).  
- Bez `service` → offer mode; status często `created`, potem `offers_prepared` (async).  
- Oferty ~5 min; odświeżenie przez `update()` (pusty/minimal).  
- SDK **nie** polluje.

## 2. `Offer` / `OfferStatus` / `Transaction`

Już w fazie 06. W 11:

- Upewnij się, że known `OfferStatus`: `in_preparation`, `available`, `unavailable`, `selected`, `bought`, `expired`.  
- Debit: `rate` może być `null`.  
- Nie rozbudowuj Offer poza fixture needs.

## 3. `Batch` (`Model\Batch\`)

| Property | Typ | Uwagi |
|---|---|---|
| `id` | `BatchId` | required |
| `href` | `?string` | |
| `status` | `?string` lub ExtensibleEnum | fixture-first |
| `shipments` | `list<…>` | cienkie refy (`ShipmentId` + status?) — best-effort |
| `createdAt` / `updatedAt` | `?DateTimeImmutable` | |

Nieznane klucze → ignore. Nie blokuj DoD na pełnym drzewie nested shipments.

## 4. Binary printout

Reuse typ z labels (`BinaryPayload` / jak nazwane w fazie 07) — **nie** duplikuj modelu bajtów.

## 5. Bulk response shapes

Ustal na fixture:

- Prefer: JSON array of shipment objects → `list<Shipment>`.  
- Alternatywa: `{ items: [...] }` → `PageResult` lub dedykowany `BulkShipmentResult`.  
- Jedna spójna reguła w hydratorze; brak `array<string,mixed>` w public return.
