# Faza 09 — Points (Paczkomaty / PaczkoPunkty) — indeks

Plan wdrożenia podzielony na osobne pliki (łatwiejszy review przed kodem).

| Plik | Treść |
|---|---|
| [00-overview.md](phase-09/00-overview.md) | Cel, stan wejściowy, kolejność, handoff |
| [01-decisions.md](phase-09/01-decisions.md) | Decyzje D200–D217 + ryzyka |
| [02-models.md](phase-09/02-models.md) | GeoPoint, Point, nested address/hours |
| [03-request.md](phase-09/03-request.md) | PointListOptions + `toQuery()` + limity |
| [04-resource.md](phase-09/04-resource.md) | Hydrator, PointsResource, Client |
| [05-openapi-contract.md](phase-09/05-openapi-contract.md) | OAS 2 paths + coverage 15/37 |
| [06-tests-fixtures.md](phase-09/06-tests-fixtures.md) | Fixtures, Unit tests, example |
| [07-manifest-dod.md](phase-09/07-manifest-dod.md) | Manifest plików, DoD, czego nie robić |

Źródła: [07-points.md](../knowledge-base/07-points.md), [02-environments-auth.md](../knowledge-base/02-environments-auth.md), wzorzec list z fazy 05/06.
