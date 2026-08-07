# Faza 12 — Testy, fixtures, docs, examples

## 1. Fixtures webhook

```
tests/Fixture/Webhook/
  shipment_confirmed.json          # z KB 10-webhooks.md
  shipment_status_changed.json
  shipment_status_changed_return.json   # + return_tracking_number
  offers_prepared.json             # skrócony, realistyczny fragment offers[]
  unknown_event.json
  invalid_missing_payload.json     # opcjonalnie
```

## 2. Unit tests

```
tests/Unit/Webhook/WebhookPayloadParserTest.php
tests/Unit/Webhook/WebhookIpAllowlistTest.php
```

Minimum asercji:

1. confirmed → typed ids + tracking  
2. status_changed + `return_tracking_number`  
3. offers_prepared → nie pada; `offers` hydratowane best-effort  
4. unknown event → `UnknownWebhookPayload`, nie exception  
5. bad JSON / brak pól znanego eventu → `InvalidWebhookPayloadException`  
6. IP in `91.216.25.0/24` / poza / IPv6 → false  
7. `event_ts` z formatu docs  

## 3. README (komplet użytkownika)

Status → **Phase 12 — Webhooks / docs / stage gate** (coverage nadal 32/37).

Sekcje must:

- Instalacja Composer  
- `ShipXClient::create` / `createPublic`  
- Auth + Environments (prod / sandbox / stage)  
- Async diagram: create → poll **lub** webhook → label  
- Krótko: Organizations, Shipments (simplified + offer), Labels, Tracking, Points, Dispatch Orders, Batches  
- **Webhooks parsing** + IP CIDR + przykład `parseJson`  
- Stage tests (`composer test-stage`, env vars)  
- OpenAPI disclaimer (unofficial)  
- Linki: knowledge-base, implementation-plan, examples (GitHub)  
- **Out-of-scope**: Geowidget, GHA, bridges, IT, InPost Global, polling, webhook **server**, HMAC, Retry  
- **Not in 0.1 / later**: MPK CRUD, COD report (faza 13)  
- BC: `0.x` may break; pin versions  
- Timeout note (D291)

## 4. Examples

Istniejące (zweryfikuj env-only, bez sekretów):

- `create-locker-shipment.php`  
- `download-label.php`  
- `track-shipment.php`  
- `list-points.php`  
- `create-dispatch-order.php`  
- `offer-mode-shipment.php`  

**Dodać:**

- `examples/parse-webhook.php` — stdin lub hardcoded fixture path; zero sieci  

Opcjonalnie (nie blokuj DoD): `download-dispatch-printout.php` jeśli brakuje.

Uwaga: `.gitattributes` export-ignore `/examples` — README: „pełne examples w repozytorium GitHub” (D294b).

## 5. CHANGELOG

Utwórz `CHANGELOG.md` (Keep a Changelog):

```markdown
## [0.1.0] - YYYY-MM-DD
### Added
- Client resources … (skrót 05–11)
- Webhook payload parser + IP allowlist
- Stage smoke suite (opt-in)
```

Tag robi maintainer po DoD — data może być `Unreleased` do momentu tagu.

## 6. docs-check (D297)

Rozszerz `tools/quality/check-documentation.php`:

- istnieją: `README.md`, `LICENSE`, `CHANGELOG.md`  
- istnieje: `examples/parse-webhook.php`  
- `README.md` zawiera case-insensitive `Webhook` (lub stały marker)  

Bez full markdown lint / link check.

## 7. Hardening (cienkie)

| Temat | Akcja |
|---|---|
| Timeout | Docs + example; default 30s bez zmian |
| Retry / X-Request-ID | **Out** |
| User-Agent | Spot-check `SdkVersion` ↔ Composer package name |
| Binary / public executor | Nie przebudowuj — tylko regresja jeśli coś padnie |

## 8. knowledge-base

Opcjonalny drobny sync `10-webhooks.md` → link do `WebhookPayloadParser` po implementacji (nie blokuj DoD). Prefer aktualizacja w tej fazie jeśli parser API ustalone.
