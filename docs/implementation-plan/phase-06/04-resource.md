# Faza 06 — Hydrator, Resource, Client

## 1. `Internal\ShipmentResponseHydrator`

```text
shipment(array $data, string $path = '$'): Shipment
shipmentList(array $collection, string $path = '$'): PageResult<Shipment>
parcel(?array / array): Parcel
offer(?array): ?Offer
transaction(?array): Transaction
customAttributes(?array): ?CustomAttributes
```

- Lista: `pageMeta` + `items[]` (object collection jak Organizations)  
- Money / Peer / Address / DateTime → `CommonResponseHydrator`  
- Brak required `id`/`status` → `ResponseMappingException`  
- VO errors → wrap  

Parcels: API czasem zwraca object zamiast array na create response — **tolerancja response**: jeśli `parcels` jest object (assoc), znormalizuj do jednoelementowej listy; jeśli list — mapuj. Request zawsze wysyła array (D116).

---

## 2. `Resource\ShipmentsResource`

```php
final class ShipmentsResource
{
    public function __construct(
        private readonly RequestExecutor $executor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {}

    /**
     * Often status=created and trackingNumber=null. This SDK does not poll.
     *
     * @return ApiResponse<Shipment>
     */
    public function create(OrganizationId $organizationId, CreateShipmentRequest $request): ApiResponse;

    /** @return ApiResponse<Shipment> */
    public function get(ShipmentId $shipmentId): ApiResponse;

    /** @return ApiResponse<PageResult<Shipment>> */
    public function list(OrganizationId $organizationId, ?ShipmentListOptions $options = null): ApiResponse;
}
```

### 2.1. create

```text
POST /v1/organizations/{id}/shipments
executor->executeDto('POST', path, $request)
decodeObject(..., 'createOrganizationShipmentV1')
ShipmentResponseHydrator::shipment
ApiResponse::fromResponse
```

### 2.2. get

```text
GET /v1/shipments/{id}
operationId: getShipmentByIdV1
```

### 2.3. list

```text
GET /v1/organizations/{id}/shipments + toQuery()
operationId: getOrganizationShipmentsV1
organizationList-style PageResult
```

### 2.4. Błędy

Decoder → `ApiExceptionFactory` (bez lokalnego match).  
Test: `validation_failed` → `ValidationException` + details; 404 → `NotFoundException`.

### 2.5. Helper prywatny

Jak w Organizations: `requireObject(Response, operationId): array` — null body → `ResponseMappingException`.

---

## 3. `ShipXClient`

```php
public function shipments(): ShipmentsResource
{
    return new ShipmentsResource($this->executor());
}
```

D127: nowa instancja per call (obok `organizations()`).

---

## 4. Test helper (Unit)

```php
private function resource(FakeHttpClient $http, ?Environment $env = null): ShipmentsResource
{
    $psr = new Psr17Factory();
    return new ShipmentsResource(new RequestExecutor(
        $env ?? Environment::sandbox(),
        $http,
        $psr,
        $psr,
        StaticTokenProvider::fromString('test-token'),
    ));
}
```
