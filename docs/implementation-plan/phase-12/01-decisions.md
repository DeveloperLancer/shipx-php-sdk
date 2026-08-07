# Faza 12 — Decyzje i ryzyka

> Numeracja **D280+** — unika kolizji z D220–D241 (faza 10) i D250–D275 (faza 11).  
> Mapowanie ze stuba monolitu: D240→D280 … D255→D296 (patrz tabela na dole).

## Ryzyka

| Ryzyko | Skutek | Mitigacja |
|---|---|---|
| Kitchen-sink (retry + X-Request-ID + GHA + archive) | Faza niekończąca się | Priorytety A–G; Retry/X-RID **out** (D280–D281) |
| OAS 3.1 `webhooks:` vs speka **3.0.3** (D50) | Drift / fail tools | **D282**: tylko `components.schemas` |
| `DateTimeParser` wymaga `+01:00`, docs mają `+0100` | Fail parse | **D284**: osobny parse webhook `event_ts` |
| Unknown event → throw | Kruche integracje | **D283**: `UnknownWebhookPayload`, nie exception |
| Coverage „dla parsera” jako operation | Mylące / count≠37 | Webhooks **poza** `operations.json` |
| Stage z write bez flagi | Śmieci w org / koszty | **D290**: writes tylko `SHIPX_STAGE_WRITES=1` |
| Commit secrets / evidence | Leak | Skip + `.gitignore` `var/stage/`; zero tokenów w fixtures |
| `offers` w webhook ≠ pełny `Offer` z GET | Hydracja pada | **D286**: tolerant hydrate (best-effort `Offer`) |
| Przykłady wycięte z dist (`.gitattributes`) | Użytkownik Packagist bez examples | **D294b**: zostaw export-ignore examples **lub** wyjmij z ignore + docs „GitHub examples” — prefer **GitHub-only** + link w README |
| Wejście „bez 11” vs release MVP+ | Niejasny tag | **D285**: parser OK bez 11; tag MVP+ wymaga 11 (już zrobione) |

## Decyzje zamknięte

| # | Decyzja | Wartość |
|---|---|---|
| D280 | Retry HTTP | **Nie** w 12 (aplikacja / przyszłość); nie retry POST |
| D281 | Auto `X-Request-ID` | **Nie** generować UUID domyślnie (zgodnie z fazą 02); opcjonalny follow-up poza 12 |
| D282 | OAS webhooks | OpenAPI **3.0.3**: schemas w `components`; **bez** keyword `webhooks:` (3.1); **bez** path `/webhooks` |
| D283 | Unknown event | `WebhookEnvelope` + extensible `WebhookEvent`; znany event → typed payload; inaczej `UnknownWebhookPayload` z `toArray(): array` — **nie** rzucać |
| D284 | `event_ts` | Format docs: `Y-m-d H:i:s O` (np. `2020-03-20 15:08:06 +0100`); `DateTimeParser::parseWebhookTs` **lub** helper w `WebhookPayloadParser` — **nie** psuć istniejącego ISO parsera odpowiedzi API |
| D285 | Zależność od 11 | Webhooks + stage + docs **nie** wymagały 11 do parsera; `offers_prepared` parsujemy i tak. Tag `v0.1.0` MVP+ = po 11 (stan obecny) |
| D286 | `offers_prepared` hydrate | Reuse `Offer` best-effort; brakujące pola → null/default; nie wymagaj pełnego kształtu GET shipment |
| D287 | IP allowlist | Stała CIDR `91.216.25.0/24`; `WebhookIpAllowlist::contains(string $ip): bool` (IPv4); IPv6 → `false`; **bez** middleware / PSR-7 |
| D288 | HMAC | Brak — InPost nie dokumentuje; tylko IP + docs |
| D289 | Parser I/O | `parseJson(string)`, `parseArray(array)` — zero sieci / filesystem; **bez** `fromPsr7Request` w 12 |
| D290 | Stage writes | Create (i cancel cleanup) tylko gdy `SHIPX_STAGE_WRITES=1`; default read-only smoke |
| D291 | Default timeout | Zostaje **30s** (D38); README: sandbox create bywa wolniejszy — podnieś timeout w `ShipXClient::create(..., timeout:)` |
| D292 | operationsCount | Nadal **37**; faza 12 = **0** nowych client ops; `implementedCount` = **32** |
| D293 | formal-decisions | FORMAL-029…032 (webhooks poza ops; unknown soft; event_ts; no HMAC server) |
| D294 | Packagist archive | Już: `.gitattributes` `export-ignore` na `/docs`, `/tests`, `/tools`, `/examples`. **D294a**: zostaw; README linkuje GitHub dla KB/plan/examples. **Nie** wyciągaj `openapi/` z dist |
| D295 | Semver | `0.x` może łamać BC; `1.0` = stabilne publiczne DTO; opisz w README + CHANGELOG |
| D296 | GitHub Actions | Nadal **out** |
| D297 | `docs-check` | Rozszerz stub: wymagaj `CHANGELOG.md`, `examples/parse-webhook.php`, sekcji Webhooks w README (string contains) — bez ciężkiego markdown lintera |
| D298 | Exception type | Invalid JSON / brak pól **znanego** eventu → `InvalidWebhookPayloadException` (extends bazowy ShipX exception); mapping API responses nadal `ResponseMappingException` |
| D299 | Scope hardening | Tylko docs timeout + weryfikacja `User-Agent`/`SdkVersion` spójne; **zero** zmian Executor retry / headers |

## Mapowanie stub → plan

| Stub | Plan |
|---|---|
| D240 | D280 |
| D241 | D281 |
| D242 | D282 |
| D243 | D283 |
| D244 | D284 |
| D245 | D285 |
| (offers hydrate) | D286 |
| D246 | D287 |
| D247 | D288 |
| D248 | D289 |
| D249 | D290 |
| D250 | D291 |
| D251 | D292 |
| D252 | D293 |
| D253 | D294 |
| D254 | D295 |
| D255 | D296 |
| (docs-check / exception / harden) | D297–D299 |

## Poza scope (świadomie)

- HTTP webhook server / middleware / Laravel–Symfony bridge  
- HMAC verification  
- Retry policy / auto `X-Request-ID`  
- Geowidget / GHA / IT envs / InPost Global  
- Polling helpers (`waitUntil…`)  
- Zmiana `operationsCount` / implementacja MPK+COD (faza 13)  
- Commit secrets / stage evidence  
- OpenAPI 3.1 upgrade  
