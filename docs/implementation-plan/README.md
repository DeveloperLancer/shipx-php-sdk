# Plan implementacji — shipx-php-sdk

Wielofazowy plan budowy SDK PHP 8.1+ dla InPost ShipX API.

Oparty na:

- bazie wiedzy: [`../knowledge-base/`](../knowledge-base/README.md)
- wzorcu: [von-halsky-php-sdk](https://github.com/DeveloperLancer/von-halsky-php-sdk)

## Zasady planu

1. **Jedna faza = jeden plik** — nie łączyć domen w jednej fazie bez potrzeby.
2. Faza ma **wejście / wyjście / Definition of Done** — bez DoD nie zamykamy fazy.
3. Każda faza z kodem PHP aktualizuje też **OpenAPI** i **resources/contract** (od fazy 03 wzwyż).
4. SDK **nie** implementuje pollingu, kolejek ani serwera webhooków.
5. GitHub Actions — poza zakresem planu (lokalne skrypty Composer wystarczą).
6. **PHPStan:** minimum **level 7** (`composer phpstan`); **docelowo level 9** (`composer phpstan:max`). Od fazy 01 oba mają przechodzić; nie obniżać floor poniżej 7.
7. **Endpointy:** pełna lista w [`../knowledge-base/15-endpoints-inventory.md`](../knowledge-base/15-endpoints-inventory.md) — implementujemy według faz, dążąc do pokrycia całego inwentarza (nie tylko MVP).

## Mapa faz

| Faza | Plik | Cel |
|---|---|---|
| 01 | [phase-01-project-skeleton.md](phase-01-project-skeleton.md) | Composer, toolchain, struktura repo |
| 02 | [phase-02-core-runtime.md](phase-02-core-runtime.md) | Environment, Auth, Http, Exception, Client shell |
| 03 | [phase-03-openapi-contract.md](phase-03-openapi-contract.md) | OpenAPI `dev` + tools/contract + coverage |
| 04 | [phase-04-shared-models.md](phase-04-shared-models.md) | VO, Address, Money, Pagination, wspólne DTO |
| 05 | [phase-05-organizations.md](phase-05-organizations.md) | Organizations resource (list/get/statistics + OAS paths) |
| 06 | [phase-06-shipments-simplified.md](phase-06-shipments-simplified.md) → [`phase-06/`](phase-06/) | Shipments create/get/list (simplified, no poll) |
| 07 | [phase-07-labels.md](phase-07-labels.md) → [`phase-07/`](phase-07/) | Labels single+bulk binary (Pdf/Zpl/Epl/Zip) |
| 08 | [phase-08-tracking-statuses.md](phase-08-tracking-statuses.md) → [`phase-08/`](phase-08/) | Tracking + Statuses + Services (`createPublic`, no Bearer) |
| 09 | [phase-09-points.md](phase-09-points.md) → [`phase-09/`](phase-09/) | Points list/get (Bearer, filters, total_pages) |
| 10 | [phase-10-dispatch-orders.md](phase-10-dispatch-orders.md) → [`phase-10/`](phase-10/) | Dispatch Orders CRUD + comments (7 ops, no printouts) |
| 11 | [phase-11-shipments-advanced.md](phase-11-shipments-advanced.md) → [`phase-11/`](phase-11/) | Cancel, offer/buy, batches, printouts |
| 12 | [phase-12-webhooks-hardening.md](phase-12-webhooks-hardening.md) → [`phase-12/`](phase-12/) | Webhooks parser + stage + docs + release gate (no Retry; 0 ops) |
| 13 | [phase-13-mpk-cod-report.md](phase-13-mpk-cod-report.md) → [`phase-13/`](phase-13/) | MPK CRUD + COD report binary (`later` → 37/37) |

## Zależności między fazami

```
01 → 02 → 03 → 04 → 05
                 ↘ 06 → 07
                 ↘ 08
                 ↘ 09
                 ↘ 10
            06 → 11
            05–10 → 12 (webhooks/docs/stage; 11 opcjonalnie przed tagiem MVP+)
            11/12 → 13 (MPK + COD report; 5 ops → domknięcie inwentarza later)
```

Fazy 07–10 mogą iść sekwencyjnie (zalecane) albo 08/09 równolegle po 06 — byle nie psuć kontraktu.

**Pokrycie API:** po fazach 05–13 dążymy do zaimplementowania całego inwentarza (37 ops).
## Definition of Done — globalne (każda faza z kodem)

- [ ] `composer quality` przechodzi (gdy skrypt już istnieje)
- [ ] `composer phpstan` (level **≥ 7**) i dążenie do zielonego `phpstan:max` (level **9**)
- [ ] Nowe publiczne API ma testy Unit
- [ ] OpenAPI zaktualizowane (od fazy 03)
- [ ] `implementation-coverage.json` zaktualizowane (od fazy 03); nowe ops z inwentarza
- [ ] Brak pollingu / sleep / „wait until confirmed” w `src/`
- [ ] Notatka w PR / changelog fazy: co świadomie odłożono

## Status

| Faza | Status |
|---|---|
| 01 | Szkielet wdrożony (`composer quality` zielone) |
| 02 | Core runtime wdrożony (`ShipXClient`, Executor, exceptions) |
| 03 | OpenAPI / contract wdrożone |
| 04 | Shared models wdrożone |
| 05 | Organizations wdrożone (3/37) |
| 06 | Shipments simplified wdrożone (6/37) |
| 07 | Labels wdrożone (9/37) |
| 08 | Tracking/Statuses/Services wdrożone (13/37) |
| 09 | Points wdrożone (15/37) |
| 10 | Dispatch Orders wdrożone (22/37) |
| 11 | Shipments advanced wdrożone (32/37) |
| 12 | Webhooks / docs / stage wdrożone (32/37; 0 nowych ops) |
| 13 | MPK + COD report wdrożone (**37/37**) |
