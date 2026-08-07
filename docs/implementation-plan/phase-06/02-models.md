# Faza 06 — Modele response i enumy

Namespace: `DevLancer\ShipX\Model\…` oraz `Model\Shipment\…`.

## 1. ExtensibleEnum

Wzorzec jak `CountryCode` (faza 04): `fromString`, `isKnown()`, publiczne `knownValues()`, passthrough nieznanych.

### 1.1. `Model\Service`

Known (minimum z [11-services-sizes.md](../../knowledge-base/11-services-sizes.md)):

- `inpost_locker_standard`, `inpost_locker_pass_thru`, `inpost_locker_allegro`, `inpost_locker_standard_smart`, `inpost_locker_allegro_smart`
- `inpost_locker_customer_service_point` (auto POP)
- `inpost_courier_standard`, `inpost_courier_express_1000`, `inpost_courier_express_1200`, `inpost_courier_express_1700`, `inpost_courier_palette`, `inpost_courier_c2c`, `inpost_courier_allegro`
- `inpost_letter_allegro`

Request create: typ `Service` (nie surowy string).

### 1.2. `Model\Shipment\ShipmentStatus`

Known minimum (kb tracking/statuses + cykl create):

`created`, `offers_prepared`, `offer_selected`, `confirmed`, `dispatched_by_sender`, `taken_by_courier`, `adopted_at_source_branch`, `sent_from_source_branch`, `out_for_delivery`, `ready_to_pickup`, `delivered`, `returned_to_sender`, `canceled`, `other` — uzupełnić częste z docs przy implementacji; nieznane OK.

### 1.3. `Model\Shipment\SendingMethod`

`dispatch_order`, `parcel_locker`, `pok`, `courier_pok` (+ passthrough).

### 1.4. `Model\Shipment\ParcelTemplate`

`small`, `medium`, `large`.

### 1.5. `Model\Shipment\OfferStatus`

`in_preparation`, `available`, `unavailable`, `selected`, `bought`, `expired`.

### 1.6. `Model\Shipment\TransactionStatus`

`initiated`, `success`, `failure`.

---

## 2. Nested response

### 2.1. `CustomAttributes`

`?PointName $targetPoint`, `?PointName $dropoffPoint`, `?SendingMethod $sendingMethod`  
JSON: `target_point`, `dropoff_point`, `sending_method`.  
Nieznane klucze: ignoruj (D130).

### 2.2. `Dimensions` / `Weight` (response)

- Dimensions: `?string $length`, `$width`, `$height`, `?string $unit` (zwykle `mm`)  
- Weight: `?string $amount`, `?string $unit` (zwykle `kg`)  

API często zwraca stringi liczb — trzymać jako string (nie float storage).

### 2.3. `Parcel`

`?string $id`, `?ParcelTemplate $template`, `?Dimensions $dimensions`, `?Weight $weight`, `?bool $isNonStandard`, opcjonalnie tracking fields jeśli API je zwraca na parcel (`?TrackingNumber` / string — jeśli brak w kb na parcel, pomiń w 06).

### 2.4. `Offer` (MVP)

| Pole | Typ |
|---|---|
| `id` | `OfferId` (required gdy object obecny) |
| `status` | `?OfferStatus` |
| `rate` | `?string` lub via Money-like — **nullable** (debit: null) |
| `currency` | `?string` |
| `service` | `?Service` lub `?string` — preferuj `?Service` |
| `carrier` | `?string` |
| `unavailabilityReasons` | `list<string>` default `[]` |

Wystarczy round-trip hydracji bez pricing UI.

### 2.5. `Transaction` (MVP)

`?int $id` / string id jeśli API tak zwraca — sprawdź fixture; preferuj `?int` lub `?string` konsekwentnie.  
`?TransactionStatus $status`, opcjonalne kwoty jeśli obecne (`?Money` / nullable strings).

---

## 3. `Shipment` (`ResponseDtoInterface`)

| PHP | JSON | Typ | Reguła |
|---|---|---|---|
| `id` | `id` | `ShipmentId` | **required** |
| `status` | `status` | `ShipmentStatus` | **required** |
| `href` | `href` | `?string` | |
| `trackingNumber` | `tracking_number` | `?TrackingNumber` | często null w `created` |
| `returnTrackingNumber` | `return_tracking_number` | `?TrackingNumber` | |
| `service` | `service` | `?Service` | |
| `reference` | `reference` | `?string` | |
| `isReturn` | `is_return` | `bool` | default `false` |
| `applicationId` | `application_id` | `?int` | |
| `createdById` | `created_by_id` | `?int` | |
| `externalCustomerId` | `external_customer_id` | `?string` | |
| `sendingMethod` | `sending_method` | `?SendingMethod` | |
| `endOfWeekCollection` | `end_of_week_collection` | `?bool` | |
| `comments` / `mpk` | | `?string` | |
| `additionalServices` | `additional_services` | `list<string>` | default `[]` |
| `customAttributes` | `custom_attributes` | `?CustomAttributes` | |
| `cod` / `insurance` | | `?Money` | Common hydrator |
| `sender` / `receiver` | | `?Peer` | Common |
| `selectedOffer` | `selected_offer` | `?Offer` | |
| `offers` | `offers` | `list<Offer>` | default `[]` |
| `transactions` | `transactions` | `list<Transaction>` | default `[]` |
| `parcels` | `parcels` | `list<Parcel>` | default `[]` |
| `createdAt` / `updatedAt` | | `?DateTimeImmutable` | |

Nieznane klucze root: ignoruj.

## 4. Hydracja VO

`ShipmentId::fromInt` / `TrackingNumber` / `PointName` — przy błędzie VO wrap → `ResponseMappingException` (jak OrganizationId w fazie 05).
