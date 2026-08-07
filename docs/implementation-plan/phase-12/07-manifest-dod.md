# Faza 12 — Manifest i Definition of Done

## 1. Manifest plików

```
src/Webhook/WebhookEnvelope.php
src/Webhook/WebhookEvent.php
src/Webhook/WebhookPayloadInterface.php
src/Webhook/ShipmentConfirmedPayload.php
src/Webhook/ShipmentStatusChangedPayload.php
src/Webhook/OffersPreparedPayload.php
src/Webhook/UnknownWebhookPayload.php
src/Webhook/WebhookPayloadParser.php
src/Webhook/WebhookIpAllowlist.php
src/Exception/InvalidWebhookPayloadException.php
src/Internal/DateTimeParser.php                    # + parseWebhookTs (opcjonalnie tu)

tests/Unit/Webhook/WebhookPayloadParserTest.php
tests/Unit/Webhook/WebhookIpAllowlistTest.php
tests/Fixture/Webhook/*.json
tests/Stage/OrganizationsStageTest.php
tests/Stage/PointsStageTest.php
tests/Stage/TrackingSandboxLimitationStageTest.php
tests/Stage/ShipmentWriteStageTest.php
tests/Contract/ContractArtifactsTest.php           # formal 1..32; implementedCount 32

examples/parse-webhook.php
openapi/openapi.yaml                               # + webhook schemas only
resources/contract/formal-decisions.json           # FORMAL-029…032
resources/contract/contract-lock.json              # sha bump
resources/contract/implementation-coverage.json    # sync only (32)

README.md
CHANGELOG.md
tools/stage/README.md
tools/quality/check-documentation.php              # D297
.gitignore                                         # var/stage/
```

## 2. Czego świadomie NIE robić

1. HTTP webhook server / middleware / framework bridge  
2. HMAC verification  
3. Retry HTTP / auto `X-Request-ID`  
4. Keyword OAS `webhooks:` / path `/webhooks`  
5. Zmiana `operationsCount` / implementacja MPK+COD  
6. Polling helpers  
7. GHA / Geowidget / InPost Global  
8. Commit secrets / stage evidence  
9. Wymaganie `test-stage` do zielonego `quality`  

## 3. Definition of Done

```bash
composer validate-project
composer contract-check
composer cs-check
composer phpstan
composer phpstan:max
composer test
composer docs-check
composer quality
# opcjonalnie lokalnie (z env):
composer test-stage
```

Checklist:

- [ ] Parser: 3 znane eventy + unknown + bad input + `event_ts` docs format  
- [ ] `WebhookIpAllowlist` + Unit  
- [ ] OAS schemas webhook (3.0.3); brak path `/webhooks`  
- [ ] FORMAL-029…032; lock sha; ops=37; implementedCount=32  
- [ ] Stage suite istnieje; skip bez env; `test` ≠ stage  
- [ ] README komplet (async, webhooks, out-of-scope, 0.x, later=13)  
- [ ] `CHANGELOG.md` + `examples/parse-webhook.php`  
- [ ] `docs-check` rozszerzony (D297)  
- [ ] Brak Retry / HMAC server / GHA  
- [ ] `quality` + `phpstan:max` zielone  

## 4. Kryteria odbioru (review)

1. Czy integrator może: body POST → `parseJson` → match event → update DB **bez** framework code z SDK?  
2. Czy `composer test` / `quality` przechodzi **bez** sekretów?  
3. Czy speka nadal 3.0.3 i 37 ops / 32 implemented?  
4. Czy out-of-scope jest w README (nie tylko w planie)?  
5. Czy `event_ts` z KB przechodzi (nie tylko ISO z colon)?  

## 5. Handoff → faza 13 / release

- Parser webhooków gotowy niezależnie od MPK  
- Maintainer: tag `v0.1.0` po DoD (MVP+ = 05–11 + 12)  
- Faza 13: MPK + COD → **37/37**; przy planowaniu 13 **przenumerować** decyzje (stub D260+ → **D300+**)  

→ [phase-13-mpk-cod-report.md](../phase-13-mpk-cod-report.md) → [`phase-13/`](../phase-13/)

## Szacunek

~**2–2,5 dnia** end-to-end.
