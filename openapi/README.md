# OpenAPI

Unofficial OpenAPI **3.0.3** description of InPost ShipX (PL), maintained with this SDK:

- Spec: [`openapi.yaml`](openapi.yaml)
- Not an official InPost document — behavioral source of truth remains Confluence
- Canonical operation list: [`../resources/contract/operations.json`](../resources/contract/operations.json)
- Paths are added when SDK resources are implemented (skeleton starts with `paths: {}`)

```bash
php tools/contract/hash-openapi.php
composer contract-check
```
