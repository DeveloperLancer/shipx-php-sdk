# Faza 10 — Dispatch Orders (zlecenia odbioru) — indeks

Plan wdrożenia podzielony na osobne pliki (łatwiejszy review przed kodem).

| Plik | Treść |
|---|---|
| [00-overview.md](phase-10/00-overview.md) | Cel, stan wejściowy, kolejność, handoff |
| [01-decisions.md](phase-10/01-decisions.md) | Decyzje D220–D241 + ryzyka |
| [02-models.md](phase-10/02-models.md) | Status, DispatchOrder, Comment, ShipmentRef |
| [03-request.md](phase-10/03-request.md) | Create / ListOptions / CommentRequest + walidacja |
| [04-resource.md](phase-10/04-resource.md) | Hydrator, DispatchOrdersResource, Client, 204 |
| [05-openapi-contract.md](phase-10/05-openapi-contract.md) | OAS 7 paths + coverage 22/37 |
| [06-tests-fixtures.md](phase-10/06-tests-fixtures.md) | Fixtures, Unit, README, example |
| [07-manifest-dod.md](phase-10/07-manifest-dod.md) | Manifest, DoD, poza scope |

Źródła: [09-dispatch-orders.md](../knowledge-base/09-dispatch-orders.md), [05-shipments.md](../knowledge-base/05-shipments.md), wzorce create/list/delete z faz 05–07.

> Poprzedni monolit w tym pliku został rozbity; numeracja decyzji **D220+** (D200–D217 = faza 09 Points).
