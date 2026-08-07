# Faza 08 — Decyzje i ryzyka

> Numeracja **D180+** — unika kolizji z D140–D161 (faza 07 Labels).

## Ryzyka

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| Client wymaga tokena, tracking publiczny | Konflikt z D23 | **D180–D182**: `publicExecutor` + `createPublic()` |
| Authed client wysyła Bearer na `/v1/tracking` | Wbrew docs | Public resources **zawsze** biorą `publicExecutor` |
| Duplikat enum statusów vs faza 06 | Drift | **D185**: reuse `ShipmentStatus` |
| Statuses/Services: object vs array | Crash hydratora | **D183/D184**: root JSON **array** + `decodeList` |
| `http_build_query` / path specjalne znaki | Złe URI | **D187**: `rawurlencode` tracking number w path |
| Sandbox „działa” w Stage | Flaky | **D194**: Unit only; README: sandbox tracking nieużywalny |
| `lock.implementedCount` ≠ coverage | Fail gate | Oba = **13** w tym samym kroku |
| Literówka `uknown_tracking_number` | Zły mapping | Mapuj **dokładny** klucz API; fixture + OAS note |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D180 | Public HTTP | Osobny `RequestExecutor` **bez** `TokenProvider` (`publicExecutor`) — te same `Environment` + HTTP deps |
| D181 | Authed client | `ShipXClient::create(...)` buduje **oba** executory; `tracking()` / `statuses()` / `services()` → `publicExecutor`; org/shipments/labels → `executor` z Bearer |
| D182 | Public-only client | `ShipXClient::createPublic(?Environment $environment = null, float $timeout = 30.0): self` — tylko public executor; `organizations()` / `shipments()` / `labels()` → `ConfigurationException` |
| D183 | Services shape | Root JSON **array**; item → `ServiceDefinition` + nested `AdditionalServiceDefinition` |
| D184 | Statuses shape | Root JSON **array** of `{name,title,description}` → `list<StatusDefinition>` |
| D185 | Status enum | `Tracking::$status` i detail status → `ShipmentStatus` (06); **nie** drugi enum |
| D186 | Service history | `TrackingServiceHistory` — hydratuj obecne pola (`updated_at`, `href`, `last_service`/ekwiwalenty z fixture); null-tolerancja |
| D187 | Path param | `/v1/tracking/{rawurlencode($trackingNumber->value)}` (+ service_history) |
| D188 | Custom attrs tracking | Typed `TrackingCustomAttributes`: `?string $size`, `?PointName $targetMachineId`, `?PointName $dropoffMachineId`, `?MachineDetail $targetMachineDetail` / dropoff; unknown keys ignoruj |
| D189 | `expected_flow` | `list<string>` jeśli elementy string; jeśli obiekty w fixture → cienkie DTO lub `list<mixed>` z hydracją bezpieczną; pusta tablica OK |
| D190 | `uknown_tracking_number` | Jawny case w `ApiExceptionFactory` → `BadRequestException`; zachowaj literówkę klucza |
| D191 | Coverage | `implementedCount = 13` |
| D192 | operationsCount | Nadal **37** |
| D193 | Lang statuses | `StatusListOptions`: `?string $lang` (`pl_PL`/`en_GB`), `?Service $shipmentType`; null → brak query; invalid lang → lokalnie `InvalidRequestException` **lub** przepuść do API (preferuj lokalnie jak Accept-Language w 05/06) |
| D194 | Sandbox | README + OAS: tracking w sandbox **nieużywalny**; Unit nie wymaga live |
| D195 | Retencja | Docs ~45 dni — tylko dokumentacja |
| D196 | formal-decisions | FORMAL-015… (public client, no Bearer on public ops, sandbox tracking) |
| D197 | StatusDefinition.name | `ShipmentStatus $name` + `string $title` + `string $description` |
| D198 | ServiceDefinition.id | `Service $id` (ExtensibleEnum) + `name` + `description` + `additionalServices` |
| D199 | ApiResponse lists | `ApiResponse` z `list<StatusDefinition>` / `list<ServiceDefinition>` (bez sztucznego PageResult — brak paginacji) |

## Poza scope (świadomie)

- Poll / waitUntilStatus  
- Cache słowników  
- Webhooks (12)  
- Pełna mapa `origin_status` ↔ name w kodzie  
- Bearer na public ops „na wszelki wypadek”  
- Points (09) / wymaganie tokena do trackingu  
