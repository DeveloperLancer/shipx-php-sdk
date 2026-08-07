# Faza 09 — Hydrator + PointsResource

## 1. `PointResponseHydrator`

```php
public static function point(array $data, string $path = '$'): Point;
/** @return PageResult<Point> */
public static function pointList(array $collection, string $path = '$'): PageResult;
```

List: `items` + `CommonResponseHydrator::pageMeta` (już czyta `total_pages`).

Reuse: `PointName::fromString`, nullable bool/string/int helpers (skopiuj wzorzec z Shipment hydrator lub wydziel private w Point hydrator).

## 2. `PointsResource`

```php
final class PointsResource
{
    /** @return ApiResponse<PageResult<Point>> */
    public function list(?PointListOptions $options = null): ApiResponse;

    /** @return ApiResponse<Point> */
    public function get(PointName $pointName): ApiResponse;
}
```

- list: `GET /v1/points` + `options->toQuery()`  
- get: `GET /v1/points/{rawurlencode}`  
- operationId: `getPointsV1` / `getPointByNameV1`  
- `decodeObject` → hydrator  

## 3. `ShipXClient::points()`

```php
public function points(): PointsResource
{
    return new PointsResource($this->requireAuthedExecutor());
}
```

Test: `createPublic()->points()` throws `ConfigurationException`.

## 4. Błędy

| Case | Exception |
|---|---|
| 404 | `NotFoundException` |
| validation / bad query | `ValidationException` / `BadRequestException` |
| limity lokalne | `InvalidRequestException`, 0 HTTP |
