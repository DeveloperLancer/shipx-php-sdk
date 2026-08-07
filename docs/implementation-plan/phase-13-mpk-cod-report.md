# Faza 13 — MPK + COD report — indeks

Plan wdrożenia podzielony na osobne pliki (łatwiejszy review przed kodem).

| Plik | Treść |
|---|---|
| [00-overview.md](phase-13/00-overview.md) | Cel, 5 ops, stan wejściowy, kolejność, handoff |
| [01-decisions.md](phase-13/01-decisions.md) | Decyzje **D300–D320** + ryzyka (renumber vs stub D260+) |
| [02-models.md](phase-13/02-models.md) | `Mpk`, `DownloadedReport`, format COD |
| [03-request.md](phase-13/03-request.md) | `MpkWriteRequest`, `MpkListOptions`, `CodReportOptions` |
| [04-resource.md](phase-13/04-resource.md) | `MpksResource`, `ReportsResource`, binary decode |
| [05-openapi-contract.md](phase-13/05-openapi-contract.md) | OAS 5 paths + coverage **37/37** + FORMAL-033…036 |
| [06-tests-docs.md](phase-13/06-tests-docs.md) | Fixtures, Unit, KB `16-mpk-reports.md`, README, examples |
| [07-manifest-dod.md](phase-13/07-manifest-dod.md) | Manifest, DoD, poza scope |

Źródła: [MPK Confluence](https://dokumentacja-inpost.atlassian.net/wiki/spaces/PL/pages/18153488/Place+of+cost+creation+MPK), [15-endpoints-inventory.md](../knowledge-base/15-endpoints-inventory.md), [05-shipments.md](../knowledge-base/05-shipments.md) (`mpk` = name), wzorce Labels binary (faza 07).  
COD query (locked z referencyjnego klienta społecznościowego + do potwierdzenia w Confluence przy impl): wymagane `start_date`, `end_date`, `format`.

> Poprzedni monolit w tym pliku został rozbity. Stare numery **D260–D271** ze stuba **kolidowały** z fazą 11 → w planie **D300–D320**.
