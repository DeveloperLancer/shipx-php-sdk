# Faza 08 — Hydratory i Resources

## 1. Hydratory (`Internal\`)

| Klasa | Wejście | Wyjście |
|---|---|---|
| `TrackingResponseHydrator::tracking` | object | `Tracking` |
| `TrackingResponseHydrator::serviceHistory` | object | `TrackingServiceHistory` |
| `StatusResponseHydrator::statusList` | list | `list<StatusDefinition>` |
| `ServiceCatalogHydrator::serviceList` | list | `list<ServiceDefinition>` |

Reuse: `CommonResponseHydrator` (nullableString/Int, dateTime, peer niepotrzebny), `ShipmentStatus`/`Service`::fromString.

Tracking number z JSON → `TrackingNumber::fromString` (catch → `ResponseMappingException`).

## 2. `TrackingResource`

```php
final class TrackingResource
{
    public function __construct(
        private readonly RequestExecutor $publicExecutor,
        private readonly JsonResponseDecoder $decoder = new JsonResponseDecoder(),
    ) {}

    /** @return ApiResponse<Tracking> */
    public function get(TrackingNumber $trackingNumber): ApiResponse;

    /** @return ApiResponse<TrackingServiceHistory> */
    public function serviceHistory(TrackingNumber $trackingNumber): ApiResponse;
}
```

Paths:

- `/v1/tracking/{rawurlencode}`  
- `/v1/tracking/{rawurlencode}/service_history`  

operationId przy decode: `getTrackingByNumberV1` / `getTrackingServiceHistoryV1`.

## 3. `StatusesResource`

```php
/** @return ApiResponse<list<StatusDefinition>> */
public function list(?StatusListOptions $options = null): ApiResponse;
```

`decodeList(..., 'getStatusesV1')` → hydrator.

## 4. `ServicesResource`

```php
/** @return ApiResponse<list<ServiceDefinition>> */
public function list(): ApiResponse;
```

Brak options w MVP. `decodeList(..., 'getServicesV1')`.

## 5. Błędy

| error key | Exception |
|---|---|
| `resource_not_found` | `NotFoundException` |
| `uknown_tracking_number` | `BadRequestException` (D190 — jawny match w factory) |
| `validation_failed` | `ValidationException` |
| invalid `lang` lokalnie | `InvalidRequestException` |

## 6. ApiExceptionFactory

Dopisz przed generic 400:

```php
$error === 'uknown_tracking_number' => new BadRequestException(...$arguments),
```

Test w `ApiExceptionFactoryTest` lub TrackingResourceTest.
