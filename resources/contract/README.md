# Contract metadata

Canonical ShipX SDK contract artifacts (phase 03+):

| File | Role |
|---|---|
| `operations.json` | Full inventory of 37 HTTP operations (from knowledge-base inventory) |
| `implementation-coverage.json` | Which `operationId`s are implemented in PHP |
| `contract-lock.json` | SHA-256 of `openapi/openapi.yaml` + locked counts |
| `formal-decisions.json` | FORMAL-001…036 package decisions |

Validate with:

```bash
composer contract-check
```

After changing the OpenAPI file, update `openapiSha256` via `php tools/contract/hash-openapi.php`.
