# Faza 13 — Modele

## 1. `Mpk` (`Model\Mpk\`)

```php
final class Mpk implements ResponseDtoInterface
{
    public function __construct(
        public readonly MpkId $id,
        public readonly string $name,
        public readonly string $description,
        public readonly ?string $href = null,
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {}
}
```

Hydracja: ISO date-times jak inne resources (`DateTimeParser::parse`). Nieznane klucze → ignore.

## 2. `DownloadedReport` (`Model\Report\`)

```php
final class DownloadedReport
{
    public function __construct(
        public readonly string $content,
        public readonly string $contentType,
        public readonly ?string $filename = null,
    ) {}
}
```

**Nie** dziedzicz po `DownloadedLabel`. PHPDoc: aplikacja zapisuje bytes na dysk.

## 3. `CodReportFormat` (`Model\Report\` lub `Model\`)

`ExtensibleEnum`; known MVP:

- `csv`

Dodawaj kolejne wartości tylko z oficjalnych docs. Wire = lowercase string w query `format`.

## 4. Shipment `mpk` (bez zmian modelu)

Już `?string` — dokumentuj w KB/README że to **name** z `Mpk::$name`.
