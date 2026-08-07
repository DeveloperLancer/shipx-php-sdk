# Faza 07 — Labels (etykiety) — indeks

Plan wdrożenia podzielony na osobne pliki (łatwiejszy review przed kodem).

| Plik | Treść |
|---|---|
| [00-overview.md](phase-07/00-overview.md) | Cel, stan wejściowy, kolejność, handoff |
| [01-decisions.md](phase-07/01-decisions.md) | Decyzje D140–D160 + ryzyka |
| [02-models.md](phase-07/02-models.md) | LabelFormat/Type/PayloadKind/BulkMethod + DownloadedLabel |
| [03-request.md](phase-07/03-request.md) | LabelDownloadOptions + bulk body DTO |
| [04-resource.md](phase-07/04-resource.md) | BinaryResponseDecoder, QueryString, LabelsResource, Client |
| [05-openapi-contract.md](phase-07/05-openapi-contract.md) | OAS binary paths + coverage 9/37 |
| [06-tests-fixtures.md](phase-07/06-tests-fixtures.md) | Fixtures binary, Unit tests, example |
| [07-manifest-dod.md](phase-07/07-manifest-dod.md) | Manifest plików, DoD, czego nie robić |

Źródła: [06-labels.md](../knowledge-base/06-labels.md), [03-conventions.md](../knowledge-base/03-conventions.md), wzorzec fazy 06 + VH binary-like response handling.
