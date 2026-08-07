# Faza 09 — PointListOptions

```php
final class PointListOptions
{
    // konstruktor z named args; toQuery(): array<string, scalar|null>
}
```

## 1. Pola → query

| Pole PHP | Query | Uwagi |
|---|---|---|
| `?Page $page` | `page`, `per_page` | API default 25; max **500** (D208) — waliduj `perPage` |
| `string\|list<string>\|null $name` | `name` | comma-join jeśli list |
| `string\|list<string>\|null $type` | `type` | np. `parcel_locker` |
| `string\|list<string>\|null $functions` | `functions` | np. `parcel_send` |
| `?int $partnerId` | `partner_id` | 0 / 33 / 30 |
| `?bool $isNext` | `is_next` | `true`/`false` |
| `?bool $paymentAvailable` | `payment_available` | |
| `?bool $location247` | `location_247` | weekend |
| `?bool $virtual` | `virtual` | |
| `?string $postCode` | `post_code` | |
| `?string $city` | `city` | |
| `?string $province` | `province` | |
| `?DateTimeInterface $updatedFrom` | `updated_from` | `DATE_ATOM` / offset |
| `?DateTimeInterface $updatedTo` | `updated_to` | |
| `?GeoPoint $relativePoint` | `relative_point` | `lat,lng` |
| `?string $relativePostCode` | `relative_post_code` | |
| `?int $maxDistance` | `max_distance` | 1..50000 m |
| `?int $limit` | `limit` | z relative_* |
| `?string $sortBy` | `sort_by` | whitelist D211 |
| `?string $sortOrder` | `sort_order` | `asc`\|`desc` |
| `list<string> $fields` | `fields` | comma; `[]` = pomiń |
| `string\|list\|null $supportedLockerTemperatures` | `supported_locker_temperatures` | `4` / `20` |

## 2. Helpery prywatne

```php
private static function boolWire(?bool $value): ?string
private static function csv(string|array|null $value): ?string
```

Null pomijane w `toQuery()` (jak reszta SDK — Executor już filtruje null).

## 3. Walidacja

- `page.perPage > 500` → `InvalidRequestException`  
- `maxDistance` poza 1..50000 → `InvalidRequestException`  
- `sortOrder` / `sortBy` poza whitelist → `InvalidRequestException` (preferowane)  

Walidacja w konstruktorze lub leniwie w `toQuery()` — **locked: konstruktor** (fail-fast jak inne Options).

Uwaga: `Page` z fazy 04 nie zna limitu 500 — albo:

- A) waliduj w `PointListOptions` dodatkowo gdy `page !== null`, albo  
- B) przekaż `perPage` osobno w options bez Page dla Points  

**Preferencja:** użyj `Page`; w `PointListOptions` po przyjęciu `Page` sprawdź `perPage <= 500`.
