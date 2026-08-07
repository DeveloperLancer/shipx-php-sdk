# 14 — Reference: von-halsky-php-sdk

Źródło wzorca: https://github.com/DeveloperLancer/von-halsky-php-sdk

ShipX SDK ma **powielać sposób budowania** (src / tests / phpstan / tools / resources), nie domenę Von Halsky.

## Co bierzemy 1:1 (koncepcyjnie)

| Obszar | Wzorzec VH |
|---|---|
| Entry | `*Client::create()` + DI konstruktor `(Environment, TokenProvider, HttpClientDependencies)` |
| Transport | PSR-18, `RequestExecutor` @internal, Symfony default, Guzzle factory suggest |
| Resources | `final class *Resource` z `RequestExecutor` |
| Wynik | `ApiResponse<T>` (data + status + headers + correlation/request id) |
| DTO | `Model\` + `Request\*Options` + `ValueObject\` |
| Błędy | Hierarchia `*Exception` + `ApiException` z `operationId` |
| Contract | `resources/contract` + `tools/contract` + `composer contract-check` |
| Toolchain | `phpstan` L7 (**floor**), `phpstan:max` L9 (**target** — utrzymywać zielone), CS Fixer PER-CS2.0, `quality` script |
| Testy | `Unit` / `Contract` / `Stage` (`@group stage` wyłączony domyślnie) |
| Ignore | `var/`, `build/`, `vendor/`, `.idea/` |

## Co adaptujemy pod ShipX

| VH | ShipX |
|---|---|
| OAuth PKCE + refresh | `StaticTokenProvider` (Bearer Manager) |
| Oficjalny OpenAPI z Redoc → extract | **Własny** `openapi/openapi.yaml` (dev) |
| `var/contract/*.json` full OAS (gitignore) | Pełna speka **w** `openapi/` (my jesteśmy autorami) |
| Stage = InPost Global stage | Sandbox = `sandbox-api-shipx-pl.easypack24.net` |
| 42 operations z oficjalnego kontraktu | Operations = to, co opisujemy w naszej OAS + coverage SDK |

## Czego nie kopiujemy (na razie)

- `.github/workflows/*` (user: nie trzeba)
- Cała złożoność Auth (PKCE, locks, token store) — zbędna dla ShipX tokena
- Multipart / form-urlencoded (ShipX MVP = JSON + binary GET labels)

## Checklist przy starcie implementacji

1. Szkielet plików jak w VH: `composer.json` scripts, `phpstan*.neon.dist`, `phpunit.xml.dist`, `.php-cs-fixer.dist.php`, `.editorconfig`, `.gitattributes`
2. Skopiować **wzorzec** `RequestExecutor` / `ApiResponse` / factories — dostosować headery (`X-User-Agent`, `X-Request-ID`, `Accept-Language`)
3. Pierwszy resource + FakeHttpClient test
4. OpenAPI skeleton + contract tools uproszczone (bez extract z Redoc)
