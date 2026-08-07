# Faza 11 — Shipments advanced (+ batches + printouts) — indeks

Plan wdrożenia podzielony na osobne pliki (łatwiejszy review przed kodem).

| Plik | Treść |
|---|---|
| [00-overview.md](phase-11/00-overview.md) | Cel, 10 ops, stan wejściowy, kolejność, handoff |
| [01-decisions.md](phase-11/01-decisions.md) | Decyzje D250–D275 + ryzyka |
| [02-models.md](phase-11/02-models.md) | Batch, offer/buy bodies, offer-mode create |
| [03-request.md](phase-11/03-request.md) | UpdateShipment, SelectOffer, Buy, Bulk, Batch |
| [04-resource.md](phase-11/04-resource.md) | ShipmentsResource+, BatchesResource, printouts DO |
| [05-openapi-contract.md](phase-11/05-openapi-contract.md) | OAS 10 paths + coverage 32/37 |
| [06-tests-fixtures.md](phase-11/06-tests-fixtures.md) | Fixtures, Unit, README, examples |
| [07-manifest-dod.md](phase-11/07-manifest-dod.md) | Manifest, DoD, poza scope |

Źródła: [05-shipments.md](../knowledge-base/05-shipments.md), [15-endpoints-inventory.md](../knowledge-base/15-endpoints-inventory.md), [11-services-sizes.md](../knowledge-base/11-services-sizes.md) (printouts), wzorce labels/DO z faz 07/10.

> Poprzedni monolit w tym pliku został rozbity; numeracja decyzji **D250+** (D220–D241 = faza 10). Faza 12 przenumerowana na **D280+** — [`phase-12/`](phase-12/).
