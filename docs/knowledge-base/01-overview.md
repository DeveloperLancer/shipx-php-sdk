# 01 — Przegląd API ShipX

## Czym jest ShipX

ShipX to główne REST API InPost PL (i IT) łączące usługi:

- przesyłki paczkomatowe (Paczkomat® / PaczkoPunkt)
- przesyłki kurierskie (standard, express, C2C, paleta)
- usługi Allegro-dedicated
- punkty odbioru/nadania (Points)
- tracking, etykiety, zlecenia odbioru (Dispatch Orders)

Zastąpiło starsze API: API v2/v4 Paczkomaty XML oraz API Trucker (kurier) — rozwój zakończony 2017-06-01.

## Charakterystyka techniczna

| Aspekt | Wartość |
|---|---|
| Styl | REST + JSON |
| Wersja ścieżki | `/v1/...` |
| Auth | Bearer token (OAuth 2.0 / token z Parcel Manager) |
| Content-Type | `application/json` (etykiety: binary) |
| Async | Tworzenie/kupno oferty — odpowiedź natychmiastowa, efekty później |
| Paginacja | `page`, `per_page` (kolekcje) |

## Główne zasoby

| Zasób | Zakres | Auth |
|---|---|---|
| Organizations | Kontekst firmy, usługi, statystyki | Tak |
| Shipments | CRUD / create / buy / cancel | Tak |
| Labels | PDF / ZPL / EPL | Tak |
| Dispatch Orders | Odbiór kurierem | Tak |
| Points | Lista paczkomatów / POP | Token Points (ten sam ShipX token) |
| Tracking | Historia statusów | **Nie** |
| Statuses | Słownik statusów | **Nie** |
| Webhooks | Push eventów | Konfiguracja w Managerze |

## Scope SDK (priorytety)

**MVP (core):**
1. Szkielet pakietu jak von-halsky (Client, Http, Exception, Auth static token, PHPStan/PHPUnit/CS)
2. OpenAPI 3.x (`dev`) + `resources/contract` + `tools/contract`
3. Organizations (get / list / statistics)
4. Shipments: create (simplified), get, list, cancel
5. Labels: single + bulk
6. Tracking + Statuses
7. Points: list / get / search

**Następne:**
8. Dispatch Orders
9. Offer mode (select offer + pay)
10. Webhook payload DTOs (parsowanie — bez serwera HTTP w SDK)
11. Batches / manifests / weekend shipments
12. Stage/sandbox smoke tests (`@group stage`)

## Czego SDK NIE robi

- Brak kolejki / sleep / poll-until-confirmed
- Brak serwera webhooków
- Brak Geowidget UI
- Brak storage tokenów / credentials
- Brak mapowania na modele frameworków (Laravel Eloquent itd.) — opcjonalne integracje później, poza core
