# Contract tools

PHP 8.1 CLI helpers that validate the SDK contract artifacts under `resources/contract` against `openapi/openapi.yaml`.

## Commands

From the repository root:

```bash
composer contract-check
# equivalent:
php tools/contract/validate-contract-data.php resources/contract

php tools/contract/hash-openapi.php
```

After editing `openapi/openapi.yaml`, refresh the lock hash:

```bash
php tools/contract/hash-openapi.php
# paste the hex into resources/contract/contract-lock.json → openapiSha256
# bump checkedAt in the same PR
```

## Rules (phase 03+)

- `operations.json` is the canonical inventory (37 operations). Empty OpenAPI `paths: {}` is valid.
- When paths appear later, every OpenAPI `operationId` must exist in the inventory with the same method + path.
- Do not regenerate `operations.json` from an empty OAS skeleton.
- `composer quality` includes `contract-check`.

Failure exits non-zero and prints `ERROR:` plus bullet lines to stderr.
