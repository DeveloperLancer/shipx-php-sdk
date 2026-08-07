# 11 — Usługi, gabaryty, sending methods

## Usługi (service IDs)

### Standard / prepaid+postpaid (locker & C2C)

| Service | Opis |
|---|---|
| `inpost_locker_standard` | Paczkomat standard (48h + przedłużenie w app) |
| `inpost_locker_pass_thru` | Podaj Dalej — ten sam punkt |
| `inpost_courier_c2c` | Kurier C2C (retail prepaid) |

### Postpaid / kontrakt — kurier

| Service | Opis |
|---|---|
| `inpost_courier_standard` | Kurier standard |
| `inpost_courier_express_1000` | Do 10:00 |
| `inpost_courier_express_1200` | Do 12:00 |
| `inpost_courier_express_1700` | Do 17:00 |
| `inpost_courier_palette` | Paleta |

### Allegro

| Service | Opis |
|---|---|
| `inpost_locker_allegro` | Allegro Paczkomat |
| `inpost_courier_allegro` | Allegro Kurier24 |
| `inpost_letter_allegro` | Allegro MiniKurier24 |

### Smart (w services org)

`inpost_locker_standard_smart`, `inpost_locker_allegro_smart`

### Auto-zmiana

`target_point` = POP (`POP-...`) → często `inpost_locker_customer_service_point`.

Dostępność usług = `organization.services` + typ konta (prepaid/postpaid).

## Carriers

`inpost_locker`, `inpost_letter`, `inpost_courier`

## Dodatkowe usługi (`additional_services`)

`sms`, `email`, `saturday` — walidowane względem wybranej usługi.

## Gabaryty Paczkomat (templates)

| Template | Gabaryt | Wymiary (wys. × szer. × głęb.) |
|---|---|---|
| `small` | A (S) | 8 × 38 × 64 cm |
| `medium` | B (M) | 19 × 38 × 64 cm |
| `large` | C (L) | 41 × 38 × 64 cm |

Max waga locker: **25 kg**.

Mapowania skrytek (D→A, E→A, H→A, I→B, J→C) — FAQ.

## Wymiary kurier

- Max: 350 × 240 × 240 cm
- Max waga: 50 kg
- Multipack: 1–99 (tylko krajowe kurier)
- `is_non_standard`: wymiar >120 cm lub suma >220 cm / niestandardowy kształt

Jednostki API: wymiary **mm**, waga **kg**.

## Sending methods (`custom_attributes.sending_method`)

Typowe wartości (z przykładów docs):

| Method | Znaczenie |
|---|---|
| `dispatch_order` | Odbiór przez kuriera (Dispatch Order) |
| `parcel_locker` | Nadanie w paczkomacie (`dropoff_point` wymagany) |
| `pok` / `courier_pok` | Punkt / POK (`dropoff_point` wymagany) |

Dokładna lista sending methods — doprecyzować przy implementacji z oficjalnej strony „Shipment sizes and services” / custom_attributes w Shipment.

## COD + Insurance

- Przy COD: insurance ≥ COD (inaczej błąd walidacji)
- Insurance wymagane przy COD dla większości usług kurierskich / Allegro letter

## Weekend (`end_of_week_collection: true`)

Tylko paczkomaty 24/7 (`location_247=true`, najlepiej `parcel_locker_only`).
Błędy: `invalid_target_point_for_end_of_week_collection`, `invalid_target_point_247_for_end_of_week_collection`.

## Manifesty / printouts (później)

- Manifest dla Dispatch Order
- Manifest dla listy shipment IDs
- Max 100; różne usługi → ZIP
