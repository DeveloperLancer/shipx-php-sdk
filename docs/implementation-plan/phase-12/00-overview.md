# Faza 12 — Overview

## Cel

Domknięcie pakietu po **MVP+** (fazy 05–11): tooling użytkownika i brama release — **bez** nowych client HTTP ops.

1. **Webhook** — DTO + parser + IP helper (**bez** HTTP servera / middleware)  
2. **Stage smoke** — `tests/Stage/`, `@group stage`, skip bez credentials  
3. **Docs + examples** — kompletny README użytkownika, CHANGELOG `0.1.0`, `parse-webhook`  
4. **Quality / contract** — brama release (`quality` + `phpstan:max`); OAS schemas webhook  
5. **Hardening** — tylko docs (timeout sandbox); **bez** Retry / auto `X-Request-ID`  

| Blok | Client ops | Coverage |
|---|---|---|
| Webhooks / stage / docs | **0** | nadal **32/37** |

`operationsCount` = **37** bez zmian. Webhooki **nie** wchodzą do `operations.json` (nie są client paths).

## Stan wejściowy (po fazie 11)

| Element | Stan | Uwaga dla 12 |
|---|---|---|
| Coverage **32/37** | Gotowe | Sync only; 5× `later` → faza 13 |
| `Offer` / `ShipmentStatus` / VO ids | Gotowe | Payloady webhook reuse |
| `DateTimeParser` (ISO `+01:00`) | Gotowe | **Niewystarczający** na `event_ts` docs (`+0100`) — osobny parser (D284) |
| `ExtensibleEnum` | Gotowe | `WebhookEvent` |
| `composer test-stage` | Skrypt jest | Brak realnych testów (`tests/Stage/.gitkeep`) |
| `docs-check` | Stub (README+LICENSE) | Rozszerzyć checklistę (D297) |
| Examples | Część MVP jest | Brak `parse-webhook.php`; uzupełnić lukę |
| `.gitattributes` | `/docs` + `/examples` export-ignore | Zweryfikować Packagist dist (D294) |
| FORMAL **1..28** | Gotowe | +FORMAL-029…032 |
| Faza 11 advanced | Gotowe | Stage writes mogą cancel; parser `offers_prepared` **nie** wymaga buy |

**Nie zaczynać 12**, dopóki: `composer quality` + `composer phpstan:max` zielone (po fazie 11).

## Kolejność wykonania (obowiązkowa)

1. Modele envelope / event / payloady — [02-models](02-models.md)  
2. Parser + `event_ts` + IP allowlist — [03-parser-ip](03-parser-ip.md)  
3. Fixtures + Unit webhook — [06-docs-examples](06-docs-examples.md) (sekcja testów)  
4. OpenAPI schemas + formal + lock — [05-openapi-contract](05-openapi-contract.md)  
5. Stage suite — [04-stage](04-stage.md)  
6. README / CHANGELOG / examples / docs-check — [06-docs-examples](06-docs-examples.md)  
7. Bramka DoD — [07-manifest-dod](07-manifest-dod.md)  

## Wyjście

- `DevLancer\ShipX\Webhook\*` + Unit  
- OAS `components.schemas` webhook (3.0.3); **brak** path `/webhooks` i keyword `webhooks:`  
- `tests/Stage/*` + skip bez env; `composer test` ≠ stage  
- README użytkownika (async + webhooks + out-of-scope + 0.x BC)  
- `CHANGELOG.md` draft `0.1.0`  
- Coverage nadal **32/37**; lock sha bump; FORMAL-029…032  
- `quality` + `phpstan:max` zielone  
- Tag `v0.1.0` = **proces maintainera** (nie automat w tej fazie)

## Handoff → faza 13 / release

- Parser webhooków gotowy niezależnie od MPK  
- Release `v0.1.0`: maintainer taguje po DoD 12 (MVP+ = fazy 05–11 w tagu)  
- Faza **13**: MPK + COD report (5 ops → **37/37**)  
- Przy planowaniu 13: **przenumerować** decyzje stuba (obecne D260+ kolidują z fazą 11) → np. **D300+**

→ [phase-13-mpk-cod-report.md](../phase-13-mpk-cod-report.md) → [`phase-13/`](../phase-13/)

## Szacunek

- Webhooks + tests + OAS schemas: **~1 dzień**  
- Stage + README/examples + CHANGELOG + contract: **+1–1,5 dnia**  
- Łącznie: **~2–2,5 dnia**  

Nie wciągać Retry, GHA, pollingu ani fazy 13.
