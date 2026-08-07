# Faza 13 — Request DTO

Namespace: `DevLancer\ShipX\Request\`.

## 1. `MpkWriteRequest` (`RequestDtoInterface`)

```php
final class MpkWriteRequest implements RequestDtoInterface
{
    public function __construct(
        public readonly string $name,
        public readonly string $description,
    ) {
        // name/description non-empty; name length ≤ 255
    }

    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
        ];
    }
}
```

Używane dla **create** i **update** (PUT pełny replace — D313).

## 2. `MpkListOptions`

```php
final class MpkListOptions
{
    public function __construct(
        public readonly ?Page $page = null,
        public readonly ?string $sortBy = null,    // jeśli docs
        public readonly ?string $sortOrder = null, // asc|desc
    ) {}

    /** @return array<string, scalar|null> */
    public function toQuery(): array;
}
```

- Min. DoD: `page` / `per_page` przez `Page`.  
- Sort: dodaj gdy Confluence / fixture list to pokazuje; nie blokuj DoD jeśli API ignoruje sort.  
- Walidacja `sort_order` ∈ {`asc`,`desc`} gdy podane.

## 3. `CodReportOptions`

```php
final class CodReportOptions
{
    public function __construct(
        public readonly DateTimeInterface $startDate,
        public readonly DateTimeInterface $endDate,
        public readonly CodReportFormat $format,
    ) {}

    /** @return array{start_date: string, end_date: string, format: string} */
    public function toQuery(): array
    {
        return [
            'start_date' => $this->startDate->format('Y-m-d'),
            'end_date' => $this->endDate->format('Y-m-d'),
            'format' => $this->format->value,
        ];
    }
}
```

- Wszystkie trzy **required** (D307) — brak defaults „pusty zakres”.  
- Opcjonalnie lokalnie: `startDate <= endDate` → `InvalidRequestException` (nie over-validate kalendarza biznesowego).  
- Jeśli oficjalne docs użyją innych nazw parametrów (`from`/`to`) — **priorytet Confluence** przy impl; zaktualizuj KB + ten plan w notatce PR.
