# Faza 07 — Binary runtime + LabelsResource

## 1. `Internal\QueryString`

Zastępuje `http_build_query` w `RequestExecutor::buildUri`.

```php
final class QueryString
{
    /**
     * @param array<string, scalar|list<scalar>|null> $query
     */
    public static function build(array $query): string;
}
```

Reguły:

1. Pomiń `null`.  
2. Scalar → `key=urlencoded(value)` (RFC3986).  
3. `list` → powtórz `key[]=value` **bez** indeksu numerycznego.  
4. Pusty array po filtracji → `''`.  

Test Unit: `['shipment_ids' => [1, 2], 'format' => 'pdf']` → zawiera `shipment_ids%5B%5D=1` i `shipment_ids%5B%5D=2` (lub zdekodowane `shipment_ids[]=`).

Istniejące testy URI (org/shipments) muszą dalej przechodzić (same skalary).

## 2. `Internal\ContentDispositionParser` (opcjonalnie osobny plik)

```php
final class ContentDispositionParser
{
    public static function filename(?string $header): ?string;
}
```

Best-effort: `filename="…"`, `filename*=UTF-8''…`.

## 3. `Serialization\BinaryResponseDecoder`

```php
final class BinaryResponseDecoder
{
    public function __construct(
        private readonly ApiExceptionFactory $exceptions = new ApiExceptionFactory(),
    ) {}

    public function decode(
        ResponseInterface $response,
        string $operationId,
        LabelFormat $requestedFormat,
        ?LabelType $type,
    ): DownloadedLabel;
}
```

Algorytm:

1. Jeśli `status >= 400` → `throw $this->exceptions->fromResponse(...)`.  
2. `$content = (string) $response->getBody()`.  
3. `$contentType = $response->getHeaderLine('Content-Type')` (trim; bez parametrów charset opcjonalnie strip).  
4. `$kind = detectKind($content, $contentType, $requestedFormat)`.  
5. `$filename = ContentDispositionParser::filename($response->getHeaderLine('Content-Disposition'))`.  
6. Return `DownloadedLabel`.  

**Nie** wołaj `JsonResponseDecoder` na 2xx.

Detect kind (kolejność):

1. Body starts with `%PDF` → Pdf  
2. Body starts with `PK\x03\x04` → Zip  
3. CT zawiera `pdf` → Pdf  
4. CT zawiera `zip` → Zip  
5. requested Zpl → Zpl  
6. requested Epl → Epl  
7. else Unknown  

## 4. `LabelsResource`

```php
final class LabelsResource
{
    private const ACCEPT = ['Accept' => '*/*'];

    /** @return ApiResponse<DownloadedLabel> */
    public function download(
        ShipmentId $shipmentId,
        ?LabelDownloadOptions $options = null,
    ): ApiResponse;

    /**
     * @param list<ShipmentId> $shipmentIds
     * @return ApiResponse<DownloadedLabel>
     */
    public function downloadMany(
        OrganizationId $organizationId,
        array $shipmentIds,
        ?LabelDownloadOptions $options = null,
        ?LabelBulkMethod $method = null, // default Get
    ): ApiResponse;
}
```

### 4.1. `download`

- Path: `/v1/shipments/{id}/label`  
- Query: `format`, opcjonalnie `type`  
- `executor->execute('GET', …, $query, self::ACCEPT)`  
- `BinaryResponseDecoder::decode(..., 'getShipmentLabelV1', …)`  
- `ApiResponse::fromResponse($label, $response)`  

### 4.2. `downloadMany` GET

- Assert ids (1..100)  
- Path: `/v1/organizations/{org}/shipments/labels`  
- Query: `shipment_ids` => list\<int\>, `format`, optional `type`  
- operationId: `getOrganizationShipmentLabelsV1`  

### 4.3. `downloadMany` POST

- Path: ten sam  
- Body: `LabelBulkDownloadRequest` via `executeDto` lub `executeJson` + Accept `*/*`  
- operationId: `createOrganizationShipmentLabelsV1`  

PHPDoc (oba entrypointy): wymaga statusu **`confirmed` lub późniejszego** oraz tokenu nadawcy; inaczej API → `invalid_action`. SDK **nie** robi lokalnego GET statusu.

## 5. `ShipXClient::labels()`

```php
public function labels(): LabelsResource
{
    return new LabelsResource($this->executor());
}
```

Nowa instancja per call (jak organizations/shipments).

## 6. Błędy (mapowanie istniejące)

| error key | Exception |
|---|---|
| `invalid_action` | `InvalidActionException` |
| `resource_not_found` | `NotFoundException` |
| `label_generation_failed` | `ApiException` (generic; brak osobnej klasy w 07) |
| `label_template_not_found` | `ApiException` |
| `validation_failed` | `ValidationException` |

Opcjonalnie później dedykowane subclass — **nie** w 07.
