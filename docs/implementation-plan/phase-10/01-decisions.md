# Faza 10 — Decyzje i ryzyka

> Numeracja **D220+** — unika kolizji z D200–D217 (faza 09 Points) oraz D180–D199 (faza 08).

## Ryzyka

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| `delete` jako `void` vs `ApiResponse` | Niespójne API | **D220**: zawsze `ApiResponse`; 204 → `data=null` |
| Comment path z `{comment_id}` | Drift od inwentarza | **D221**: path kończy się na `/comment` |
| `IntId` w normalizerze → string | Body `["1","2"]` vs int | **D222**: `jsonSerialize` używa `ShipmentId->value` (int), jak labels |
| Printouts „może 10/11” | Scope creep | **D223**: wyłącznie faza 11 |
| „Naprawa” typo `various_types_of_carrie` | Drift error keys | **D224**: mapuj klucz **jak w API** |
| Poll `external_id` w SDK | Łamie regułę no-poll | **D225**: PHPDoc + README; zero wait |
| `office_hours` object vs string | Blokada hydratora | **D226**: request `?string`; response best-effort |
| Comment mutate return type niejasny | Union hell | **D238**: `ApiResponse<DispatchOrderComment>` |
| Lokalna walidacja confirmed/carrier | Fałszywe 400 przed HTTP | **D231–D232**: tylko non-empty; API waliduje resztę |
| `lock.implementedCount` ≠ coverage | Fail gate | Oba = **22** w tym samym kroku |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D220 | DELETE DO / comment | HTTP 204/205 → `ApiResponse` z `data=null` (`JsonResponseDecoder` faza 02) |
| D221 | Comment endpoints | Path `/…/comment` (bez `{comment_id}`); create/update body `{ "comment": "..." }`; delete bez body |
| D222 | Create `shipments` | `list<ShipmentId>` (min 1); JSON **array of int** via `->value` (docs KB bywa string — SDK jak labels) |
| D223 | Printouts | **Out** z 10 → faza 11 + `BinaryResponseDecoder` |
| D224 | Error keys | Zachowaj upstream typos (`various_types_of_carrie`); nie „poprawiaj” w factory |
| D225 | `external_id` | Może być null po create; aplikacja odświeża `get()` / webhook — SDK **nie** polluje |
| D226 | `office_hours` | Request: `?string $officeHours`; response: `?string` (object → ignore / stringify tylko jeśli trywialne) |
| D227 | Address | `AddressInput` (create) / `Address` (response) z fazy 04 |
| D228 | Status | `DispatchOrderStatus` ExtensibleEnum: known `new`, `sent`; passthrough |
| D229 | Org scoping | create/list/comments: `OrganizationId` w path; get/delete: tylko `DispatchOrderId` |
| D230 | List filters | `status` (single lub comma `new,sent`), `tracking_number`, `Page` |
| D231 | Local validation | non-empty shipments; non-empty name/phone (trim); **bez** „confirmed” lokalnie |
| D232 | Carrier mix | Nie waliduj locker XOR courier w SDK — API → `various_types_of_carrie` |
| D233 | Coverage | `implementedCount = 22` (15 + 7) |
| D234 | operationsCount | Nadal **37** |
| D235 | Price | `?Money` (debit → często null) |
| D236 | Nested shipments | Cienkie `DispatchOrderShipmentRef`: `ShipmentId $id`, `?TrackingNumber`, `?string $href` |
| D237 | No auto-create | Żadnego `createShipmentAndDispatch` / auto DO po shipment create |
| D238 | Comment mutate return | `addComment` / `updateComment` → `ApiResponse<DispatchOrderComment>`; hydrator toleruje body comment **lub** DO z polem/listą comments |
| D239 | Auth | Bearer via `requireAuthedExecutor()`; `createPublic()->dispatchOrders()` → `ConfigurationException` |
| D240 | formal-decisions | FORMAL-022…024 (204 null, typo error key, no poll/auto-DO) |
| D241 | Statuses nested | `statuses` best-effort (`list` cienkich obiektów lub stringów); nie blokuje DoD |

## Poza scope (świadomie)

- Printouts / manifest PDF  
- Auto DO po create shipment  
- `waitUntilExternalId` / sleep / polling  
- Stałe zlecenia odbioru (poza create API)  
- Lokalna walidacja confirmed / carrier homogeneity  
- „Poprawianie” literówek error keys  
- Zmiana `operationsCount`  
- Offer mode / shipment advanced (faza 11)  
