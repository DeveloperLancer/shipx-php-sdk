# Faza 12 — Parser + IP allowlist

## 1. `WebhookPayloadParser`

```php
final class WebhookPayloadParser
{
    public function parseJson(string $json): WebhookEnvelope;

    /** @param array<string, mixed> $data */
    public function parseArray(array $data): WebhookEnvelope;
}
```

### Reguły

1. `parseJson`: `json_decode` → assoc; fail → `InvalidWebhookPayloadException`.  
2. Root musi być object/array asocjacyjna z kluczami envelope.  
3. `event_ts` → D284 (`parseWebhookTs`).  
4. `event` → `WebhookEvent::fromString`.  
5. `organization_id` → `OrganizationId`.  
6. `payload` musi być array (object JSON).  
7. Dispatch po `event`:
   - known → typed payload (wymagane pola)  
   - unknown / `!isKnown()` → `UnknownWebhookPayload` z surowym `payload`  
8. **Zero** I/O sieci / plików (D289).  
9. **Bez** PSR-7 w public API.

### `event_ts` (D284)

Docs: `2020-03-20 15:08:06 +0100` (`Y-m-d H:i:s O`).

Opcje implementacji (wybierz jedną, spójną):

- `DateTimeParser::parseWebhookTs(string $value, string $path = '$'): DateTimeImmutable`  
- albo private/static w parserze webhooków  

**Nie** zmieniaj walidacji ISO odpowiedzi API (`+01:00`) — to inny kontrakt.

Akceptuj też wariant z colon w offsetcie jeśli `DateTimeImmutable` go zje — ale **must** przechodzić format z knowledge-base.

## 2. Hydracja znanych payloadów

### `shipment_confirmed`

Wymagane: `shipment_id`, `tracking_number`.

### `shipment_status_changed`

Wymagane: `shipment_id`, `status`.  
Opcjonalne: `tracking_number`, `return_tracking_number` (docs: przy `returned_to_sender`).

### `offers_prepared`

Wymagane: `shipment_id`.  
`offers`: lista; każdy element → best-effort `Offer` (D286). Element bez `id` → pomiń **lub** fail — **prefer fail element / skip invalid item** z dokumentacją; DoD: fixture z docs-shaped offers nie pada.

Reuse istniejącego hydratora Offer jeśli da się wywołać bez pełnego Shipment context; w razie potrzeby cienki `WebhookOfferHydrator` w `Webhook\` lub `Internal\`.

## 3. `WebhookIpAllowlist`

```php
final class WebhookIpAllowlist
{
    public const CIDR = '91.216.25.0/24';

    public static function contains(string $ip): bool;
}
```

- Tylko IPv4 w zakresie CIDR → `true`  
- Poza zakresem / invalid / IPv6 → `false`  
- **Bez** middleware; aplikacja woła helper przy odbiorze POST  

Docs (README + KB): healthcheck GET 200; lowercase paths; whitelist IP.

## 4. Unit (minimum — szczegóły w 06)

- confirmed / status_changed (+ return TN) / offers_prepared  
- unknown event → Unknown, no throw  
- bad JSON → exception  
- `event_ts` z formatu docs  
- IP in/out / IPv6 false  
