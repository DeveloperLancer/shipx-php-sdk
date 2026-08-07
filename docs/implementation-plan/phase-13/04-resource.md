# Faza 13 — Resources

## 1. `BinaryResponseDecoder` (rozszerzenie)

Dodaj metodę (nazwa robocza):

```php
public function decodeBinary(ResponseInterface $response, string $operationId): DownloadedReport
```

Zachowanie:

- Status ∉ 2xx → `ApiExceptionFactory::fromResponse` (jak labels)  
- Body → string; Content-Type (jak labels); filename z `ContentDispositionParser`  
- **Bez** `LabelFormat` / `LabelPayloadKind`  

Istniejące `decode(...): DownloadedLabel` bez breaking changes.

## 2. `MpkResponseHydrator` (`Internal\`)

- `mpk(array $data, string $path): Mpk`  
- `mpkPage(array $data, string $path): PageResult<Mpk>` (meta jak Organizations/Points)

## 3. `MpksResource`

```php
final class MpksResource
{
    /** @return ApiResponse<PageResult<Mpk>> */
    public function list(OrganizationId $organizationId, ?MpkListOptions $options = null): ApiResponse;

    /** @return ApiResponse<Mpk> */
    public function create(OrganizationId $organizationId, MpkWriteRequest $request): ApiResponse;

    /** @return ApiResponse<Mpk> */
    public function get(MpkId $mpkId): ApiResponse;

    /** @return ApiResponse<Mpk> */
    public function update(MpkId $mpkId, MpkWriteRequest $request): ApiResponse;
}
```

Paths:

| Method | Path |
|---|---|
| list | `GET /v1/organizations/{id}/mpks` |
| create | `POST /v1/organizations/{id}/mpks` |
| get | `GET /v1/mpks/{id}` |
| update | `PUT /v1/mpks/{id}` |

- create: expect 201 (test akceptuj 200/201 jak inne create)  
- JSON decoder object / page  
- Błędy: `resource_not_found`, `validation_failed` (unique name) — istniejące mapowanie  

PHPDoc (D314): renaming MPK does not rewrite historical shipment `mpk` strings.

## 4. `ReportsResource`

```php
final class ReportsResource
{
    /** @return ApiResponse<DownloadedReport> */
    public function cod(OrganizationId $organizationId, CodReportOptions $options): ApiResponse;
}
```

- `GET /v1/organizations/{id}/reports/cod` + query z options  
- Headers: `Accept: */*`  
- `decodeBinary(..., 'getOrganizationCodReportV1')`  
- Brak zapisu na dysk w SDK  

## 5. `ShipXClient`

```php
public function mpks(): MpksResource;
public function reports(): ReportsResource;
```

Oba → `requireAuthedExecutor()`.
