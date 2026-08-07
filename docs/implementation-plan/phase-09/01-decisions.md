# Faza 09 — Decyzje i ryzyka

> Numeracja **D200+** — unika kolizji z D180–D199 (faza 08 Tracking).

## Ryzyka

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| Points mylone z public tracking | Brak Bearer / 401 | **D200**: tylko authed executor |
| `get` path vs `?name=` | Duplikacja API | **D201**: `get()` = path; filter `name` tylko w `list()` |
| „Wszystkie pola Point” typed | Tydzień hydratora | **D202–D203**: core solidny; extended best-effort; ignore unknown |
| Multi filters jako `name[]=` | Rozjazd z docs | **D205**: **comma-separated** jedna wartość |
| Host `api.inpost.pl` | Zły base | **D209**: wyłącznie Environment ShipX |
| Helpers `parcelLockersInCity` w `src/` | Scope creep | Tylko example/README |
| Idealna hydracja obscure fields | Blokada fazy | **D217**: nie blokuj DoD |
| `lock.implementedCount` ≠ coverage | Fail gate | Oba = **15** w tym samym kroku |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D200 | Auth | **Bearer** przez `requireAuthedExecutor()`; `createPublic()->points()` → `ConfigurationException` |
| D201 | `get(PointName)` | `GET /v1/points/{rawurlencode(name)}` — `getPointByNameV1` |
| D202 | Point core | Typed: `name` (`PointName`), `displayName`, `type` (`list<string>`), `status`, `location` (`GeoPoint`), address, `functions`, `paymentAvailable`, `location247`, `openingHours`, `href`, `distance?`, … (szczegóły w 02-models) |
| D203 | Point extended | Best-effort nullable; brak w JSON → null; **nieznane klucze ignoruj** |
| D204 | Bool query | `true` / `false` lowercase string |
| D205 | Multi `name`/`type`/`functions`/`fields` | Lista → **comma-separated** (`name=a,b`); **nie** `name[]` |
| D206 | `relative_point` | `"{lat},{lng}"` bez spacji; `GeoPoint` w options |
| D207 | Paginacja | `Page` + `PageResult` z **`totalPages`** z JSON `total_pages` |
| D208 | Limity lokalne | `per_page` 1..500; `max_distance` 1..50000 (m); naruszenie → `InvalidRequestException` przed HTTP |
| D209 | Base URI | Tylko Environment (sandbox/prod ShipX); **nie** hardcodować `api.inpost.pl` |
| D210 | `fields` | `list<string>` → `fields=a,b,c`; puste = pomiń |
| D211 | Sort | `sort_by`: `name` \| `distance_to_relative_point` \| `status`; `sort_order`: `asc`\|`desc` (waliduj lokalnie lub przepuść — preferuj lokalnie jak lang) |
| D212 | Coverage | `implementedCount = 15` |
| D213 | operationsCount | Nadal **37** |
| D214 | Cache | **Brak** w SDK; README: app cache + `updated_from` |
| D215 | Geowidget | Poza SDK — disclaimer README |
| D216 | formal-decisions | FORMAL-019… (Bearer Points, ShipX host, no Geowidget/cache) |
| D217 | Hydracja MVP | Core z fixture obowiązkowy; obscure extended **nie** blokuje DoD |

## Poza scope (świadomie)

- Geowidget JS/CSS / embed  
- Google Maps / Leaflet helpers  
- Cache / Redis / file persist  
- Wrappery `parcelLockersInCity()` w `src/`  
- Osobny host `api.inpost.pl`  
- Public (no-token) points  
- Idealna hydracja 100% extended fields  
