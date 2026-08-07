# Faza 07 — Modele

Namespace: `DevLancer\ShipX\Model\Label\`.

## 1. `LabelFormat` (request + echo w wyniku)

Zamknięty typ (nie ExtensibleEnum):

```php
final class LabelFormat implements Stringable
{
    private function __construct(public readonly string $value) {} // wire value

    public static function pdf(): self { return new self('pdf'); }
    public static function zpl(): self { return new self('zpl'); }
    public static function epl(): self { return new self('epl'); }

    public static function fromWire(string $value): self; // trim + strtolower; unknown → InvalidRequestException

    public function toWire(): string { return $this->value; }
}
```

| PHP | Wire |
|---|---|
| `LabelFormat::pdf()` | `pdf` |
| `LabelFormat::zpl()` | `zpl` |
| `LabelFormat::epl()` | `epl` |

## 2. `LabelType` (opcjonalny)

```php
final class LabelType implements Stringable
{
    public static function normal(): self;   // wire: normal
    public static function a6(): self;       // wire: A6  (case sensitive!)
    public static function dpi300(): self;   // wire: dpi300

    public static function fromWire(string $value): self;
    public function toWire(): string;
}
```

`dpi300` sensowny głównie z ZPL + wybrane usługi — **nie** blokuj lokalnie (API zwróci błąd).

## 3. `LabelBulkMethod`

```php
final class LabelBulkMethod
{
    private function __construct(public readonly string $value) {}

    public static function get(): self { return new self('get'); }
    public static function post(): self { return new self('post'); }

    public function isGet(): bool { return $this->value === 'get'; }
    public function isPost(): bool { return $this->value === 'post'; }
}
```

(D161: bez native PHP `enum`.)

## 4. `LabelPayloadKind` (wynik detekcji)

| Case | Znaczenie |
|---|---|
| `Pdf` | magic `%PDF` lub CT `application/pdf` |
| `Zip` | magic `PK\x03\x04` lub CT `application/zip` |
| `Zpl` | requested format zpl + text/octet |
| `Epl` | requested format epl + text/octet |
| `Unknown` | fallback |

## 5. `DownloadedLabel`

```php
final class DownloadedLabel
{
    public function __construct(
        public readonly string $content,
        public readonly string $contentType,
        public readonly LabelFormat $format,
        public readonly ?LabelType $type,
        public readonly LabelPayloadKind $kind,
        public readonly ?string $filename = null,
    ) {}
}
```

Nie implementuje `ResponseDtoInterface` jeśli marker jest pod JSON hydrators — OK jako osobny binary result type w `ApiResponse<DownloadedLabel>`.

ZIP: różne usługi w bulk → często ZIP; ta sama usługa → jeden plik (docs).
