# Faza 12 — Modele webhook

Namespace: `DevLancer\ShipX\Webhook\` (publiczne API parsera — nie `Internal\`).

## 1. Envelope

```php
final class WebhookEnvelope
{
    public function __construct(
        public readonly DateTimeImmutable $eventTs,
        public readonly WebhookEvent $event,
        public readonly OrganizationId $organizationId,
        public readonly WebhookPayloadInterface $payload,
    ) {}
}
```

## 2. `WebhookEvent` (ExtensibleEnum)

Known values (snake_case jak w JSON):

- `shipment_confirmed`
- `shipment_status_changed`
- `offers_prepared`

Unknown string → `fromString` OK (`isKnown() === false`).

Stałe fabryczne opcjonalne (`WebhookEvent::shipmentConfirmed()`), nie obowiązkowe dla DoD.

## 3. Payload interface + typed

```php
interface WebhookPayloadInterface {}
```

| Event | Klasa | Pola |
|---|---|---|
| `shipment_confirmed` | `ShipmentConfirmedPayload` | `ShipmentId $shipmentId`, `TrackingNumber $trackingNumber` |
| `shipment_status_changed` | `ShipmentStatusChangedPayload` | `ShipmentId $shipmentId`, `ShipmentStatus $status`, `?TrackingNumber $trackingNumber`, `?TrackingNumber $returnTrackingNumber` |
| `offers_prepared` | `OffersPreparedPayload` | `ShipmentId $shipmentId`, `list<Offer> $offers` |
| inne / nieznany | `UnknownWebhookPayload` | `toArray(): array` (surowy `payload` object/array) |

`OffersPreparedPayload`: hydracja `Offer` **tolerancyjna** (D286) — id wymagane jeśli obecne w elemencie; reszta best-effort. Pusta lista `offers` dozwolona jeśli klucz brak / `[]`.

## 4. Exception

```php
final class InvalidWebhookPayloadException extends /* ShipX root exception */
```

Użycie:

- nie-JSON / nie-object root  
- brak `event_ts` / `event` / `organization_id` / `payload`  
- znany event z brakującymi wymaganymi polami payload  

**Nie** używać na unknown event.

## 5. Czego nie modelować

- PSR-7 Request / Response  
- Signature / HMAC headers  
- Persisted delivery log  
- Osobny „WebhookResource” HTTP  
