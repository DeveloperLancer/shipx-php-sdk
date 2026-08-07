# Faza 12 — Webhooks parser, stage, docs, release gate — indeks

Plan wdrożenia podzielony na osobne pliki (łatwiejszy review przed kodem).

| Plik | Treść |
|---|---|
| [00-overview.md](phase-12/00-overview.md) | Cel, 0 ops, stan wejściowy, kolejność, handoff |
| [01-decisions.md](phase-12/01-decisions.md) | Decyzje **D280–D299** + ryzyka (renumber vs stary stub D240+) |
| [02-models.md](phase-12/02-models.md) | Envelope, event, payloady, exception |
| [03-parser-ip.md](phase-12/03-parser-ip.md) | `WebhookPayloadParser` + `WebhookIpAllowlist` + `event_ts` |
| [04-stage.md](phase-12/04-stage.md) | Suite `@group stage`, env, writes gate |
| [05-openapi-contract.md](phase-12/05-openapi-contract.md) | OAS schemas (3.0.3), FORMAL-029…032, lock |
| [06-docs-examples.md](phase-12/06-docs-examples.md) | README, CHANGELOG, examples, docs-check |
| [07-manifest-dod.md](phase-12/07-manifest-dod.md) | Manifest, DoD, poza scope |

Źródła: [10-webhooks.md](../knowledge-base/10-webhooks.md), [12-sdk-design-notes.md](../knowledge-base/12-sdk-design-notes.md), [02-environments-auth.md](../knowledge-base/02-environments-auth.md), wzorce ExtensibleEnum / Offer z faz 04–06/11.

> Poprzedni monolit w tym pliku został rozbity. Stare numery **D240–D255** ze stuba **kolidowały** z fazami 10–11 → w planie **D280–D299**. Faza 13 (stub) nadal ma D260+ kolidujące z 11 — przenumerować przy planowaniu 13 (np. D300+).
