# Stage / sandbox smoke tests

Opt-in live tests against a real ShipX environment. They are **excluded** from `composer test` / `composer quality`.

## Run

```bash
# required
export SHIPX_TOKEN=...
export SHIPX_ORG_ID=...

# optional
export SHIPX_ENV=sandbox          # sandbox | production | custom id
export SHIPX_BASE_URI=https://... # required when SHIPX_ENV is custom
export SHIPX_STAGE_WRITES=1       # enable create/cancel smoke
export SHIPX_TARGET_POINT=KRA012  # locker name for write smoke

composer test-stage
```

PowerShell:

```powershell
$env:SHIPX_TOKEN='...'
$env:SHIPX_ORG_ID='...'
composer test-stage
```

## Safety

- Do **not** commit tokens, `.env`, or logs under `var/stage/`.
- Default suite is **read-only**. Writes require `SHIPX_STAGE_WRITES=1`.
- Prefer sandbox (`Environment::sandbox()` / `SHIPX_ENV=sandbox`).
- Redact Authorization headers before sharing failure output.

## Environments

| Id | Base URL |
|---|---|
| `sandbox` | `https://sandbox-api-shipx-pl.easypack24.net` |
| `production` | `https://api-shipx-pl.easypack24.net` |
| custom / stage IT | set `SHIPX_ENV` + `SHIPX_BASE_URI` (see knowledge-base) |

See [`docs/knowledge-base/02-environments-auth.md`](../../docs/knowledge-base/02-environments-auth.md).
