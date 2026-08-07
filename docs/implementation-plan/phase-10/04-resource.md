# Faza 10 — Hydrator + DispatchOrdersResource

## 1. `DispatchOrderResponseHydrator` (`@internal`)

Metody:

| Metoda | Wejście | Wyjście |
|---|---|---|
| `dispatchOrder(array $data)` | obiekt DO | `DispatchOrder` |
| `dispatchOrderList(array $collection)` | paginated | `PageResult<DispatchOrder>` |
| `comment(array $data)` | obiekt comment **lub** DO-shaped | `DispatchOrderComment` (D238) |

Reuse: `CommonResponseHydrator` (address, money, pageMeta, dates, nullable*).

Comment hydrate (D238):

1. Jeśli body ma `comment` (string) + opcjonalnie `id` / `created_at` → comment bezpośrednio.  
2. Jeśli body wygląda na DO (`id` + `status` + `comments` list) → weź ostatni element `comments` lub top-level `comment` string.  
3. Inaczej → `ResponseMappingException`.

---

## 2. `DispatchOrdersResource`

```php
final class DispatchOrdersResource
{
    /** @return ApiResponse<DispatchOrder> */
    public function create(OrganizationId $organizationId, CreateDispatchOrderRequest $request): ApiResponse;

    /** @return ApiResponse<PageResult<DispatchOrder>> */
    public function list(OrganizationId $organizationId, ?DispatchOrderListOptions $options = null): ApiResponse;

    /** @return ApiResponse<DispatchOrder> */
    public function get(DispatchOrderId $dispatchOrderId): ApiResponse;

    /** @return ApiResponse<null> */
    public function delete(DispatchOrderId $dispatchOrderId): ApiResponse;

    /** @return ApiResponse<DispatchOrderComment> */
    public function addComment(OrganizationId $organizationId, DispatchOrderId $id, string $comment): ApiResponse;

    /** @return ApiResponse<DispatchOrderComment> */
    public function updateComment(OrganizationId $organizationId, DispatchOrderId $id, string $comment): ApiResponse;

    /** @return ApiResponse<null> */
    public function deleteComment(OrganizationId $organizationId, DispatchOrderId $id): ApiResponse;
}
```

### 2.1. Paths / HTTP

| Method | Path | Call |
|---|---|---|
| create | `POST /v1/organizations/{org}/dispatch_orders` | `executeDto` + decode object |
| list | `GET …/dispatch_orders` + query | `execute` + `pointList`-style |
| get | `GET /v1/dispatch_orders/{id}` | bez org |
| delete | `DELETE /v1/dispatch_orders/{id}` | decode **nullable** object / null body |
| addComment | `POST …/{id}/comment` | `executeDto(CommentRequest)` |
| updateComment | `PUT …/{id}/comment` | j.w. |
| deleteComment | `DELETE …/{id}/comment` | 204 → null |

operationId przekazuj do decoder jak w innych resource.

Create: akceptuj 201 jak 2xx (Executor już traktuje success range).

### 2.2. 204 (D220)

```php
$payload = $this->decoder->decodeObject($response, $operationId); // może null
return ApiResponse::fromResponse(null, $response);
```

Nie rzucaj `ResponseMappingException` na puste body przy delete*.

PHPDoc na `create` / `get`: aplikacja odświeża `external_id` — SDK nie polluje.

---

## 3. `ShipXClient::dispatchOrders()`

```php
public function dispatchOrders(): DispatchOrdersResource
{
    return new DispatchOrdersResource($this->requireAuthedExecutor());
}
```

Test: `createPublic()->dispatchOrders()` → `ConfigurationException` (D239).

---

## 4. Błędy (fixtures → exception mapping)

| error key | Exception (istniejący factory) |
|---|---|
| `validation_failed` | Validation / BadRequest (jak dziś) |
| `already_dispatched` | BadRequest (lub mapowanie po statusie HTTP) |
| `various_types_of_carrie` | **exact key** (D224) |
| `dispatch_point_and_address_cannot_be_mixed` | BadRequest |
| `invalid_status` | BadRequest |
| `invalid_range` | BadRequest |
| `access_forbidden` / 403 | Forbidden |
| 404 | NotFound |

Bez nowych wyjątków domenowych w tej fazie — reuse `ApiExceptionFactory`.
