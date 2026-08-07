# Faza 06 — Decyzje i ryzyka

## Ryzyka (z 01–05 + domain)

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| Org Context „przy okazji” | Sprzeczność z D21/D93 | **D110**: zawsze `OrganizationId` w create/list |
| Pełna hydracja Offer/Transaction | Tydzień scope | **D111**: MVP nested — hydratuj gdy obecne; rzadkie pola nullable |
| Offer mode create bez `service` | Wciąga select/buy | **D115/D128**: create **wymaga** `service` |
| `parcels` object vs array w API | Niespójny JSON | **D116**: public API `list<ParcelInput>`; JSON **zawsze** array |
| Polling po create | Łamie zasadę SDK | **D124**: dokładnie 1 HTTP request; PHPDoc + README |
| Złe wcięcie OAS schemas | Martwe `$ref` | Tylko `components.schemas`; `contract-check` |
| `lock.implementedCount` ≠ coverage | Fail gate | Oba = **6** w tym samym kroku |
| Walidacja InPost (COD≤insurance, phone) | Scope creep | **D117**: tylko required lokalne |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D110 | Org scoping | `create(OrganizationId, …)`, `list(OrganizationId, …)`; `get(ShipmentId)` bez org |
| D111 | Nested response | `Parcel`, `Offer`, `Transaction`, `CustomAttributes` — hydratuj gdy obecne |
| D112 | Status | `ShipmentStatus` ExtensibleEnum — znane z kb (created…confirmed, logistics, delivered, canceled, …); reszta passthrough |
| D113 | Service | `Service` ExtensibleEnum — stałe z `11-services-sizes.md`; request + response |
| D114 | List filters MVP | `page`/`per_page`, `status`, `tracking_number`, `service`, `reference`, `id`; sort → faza 11 |
| D115 | Create mode | Tylko simplified: `service` **wymagane** |
| D116 | Parcels normalize | `list<ParcelInput>` (min 1); JSON zawsze tablica; template **xor** dimensions+weight |
| D117 | Walidacja lokalna | Non-empty parcels; service required; receiver required gdy `!isReturn`; **bez** regex phone/email; **bez** insurance≥COD |
| D118 | CustomAttributes | `?PointName $targetPoint`, `?PointName $dropoffPoint`, `?SendingMethod $sendingMethod` |
| D119 | SendingMethod | ExtensibleEnum: min. `dispatch_order`, `parcel_locker`, `pok`, `courier_pok` |
| D120 | Parcel template | ExtensibleEnum: `small`, `medium`, `large` |
| D121 | Money | `?Money $cod`, `?Money $insurance` — JSON number (D79a) |
| D122 | Peer | `PeerInput` z fazy 04 |
| D123 | `isReturn` | Gdy `true`, receiver może być null |
| D124 | Async | Create **nigdy** nie woła follow-up `get`; typowo `status=created`, `trackingNumber=null` |
| D125 | Coverage | `implementedCount = 6` |
| D126 | operationsCount | Nadal **37** |
| D127 | Client wiring | `shipments(): new ShipmentsResource($this->executor())` — nowa instancja |
| D128 | Offer mode payload | **Nie** w 06 |
| D129 | Example | `examples/create-locker-shipment.php` — env vars, bez tokena w repo |
| D130 | Unknown JSON keys | Ignoruj w response (bez public raw bag w 06) |
| D131 | List status filter | MVP: **jeden** status (string / ShipmentStatus); multi → 11 |
| D132 | Create HTTP | `RequestExecutor::executeDto('POST', …)` |
| D133 | Empty decode | `decodeObject` null na create/get/list → `ResponseMappingException` |
| D134 | `onlyChoiceOfOffer` | Dozwolone w request DTO; **bez** select/buy API |
| D135 | Dimensions units | Request: length/width/height jako string\|number zgodne z API (`mm`); weight `kg` — trzymaj stringi znormalizowane jak w docs przykładach |

## Poza scope (świadomie)

- `waitUntilConfirmed` / sleep / retry  
- Offer mode + select/buy / bulk / batches  
- Cancel / update shipment  
- Labels / dispatch / webhooks server  
- Fluent builders  
- Auto-rewrite service POP → customer_service_point  
