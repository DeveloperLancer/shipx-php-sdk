# 10 — Webhooks

Push z InPost o zmianach przesyłki. Konfiguracja URL w Parcel Manager → Moje konto → API (prod i sandbox osobno).

## Wymagania URL

1. Poprawna struktura URL
2. Dostępny zasób
3. Odpowiedź **HTTP 200** na **GET** (healthcheck)

Ścieżki lowercase.

## Źródło IP

Webhooks z zakresu: **`91.216.25.0/24`** (prod i sandbox).

Aplikacja powinna whitelistingować; SDK może tylko dostarczyć stałą / helper walidacji IP.

## Eventy (poznane)

| Event | Kiedy |
|---|---|
| `shipment_confirmed` | Przesyłka potwierdzona + tracking |
| `shipment_status_changed` | Zmiana statusu logistycznego |
| `offers_prepared` | Oferty gotowe (offer mode) |

### shipment_confirmed

```json
{
  "event_ts": "2020-03-20 15:08:06 +0100",
  "event": "shipment_confirmed",
  "organization_id": 1,
  "payload": {
    "shipment_id": 49,
    "tracking_number": "602677439331630337653846"
  }
}
```

### shipment_status_changed

```json
{
  "event_ts": "2020-03-20 15:08:42 +0100",
  "event": "shipment_status_changed",
  "organization_id": 1,
  "payload": {
    "shipment_id": 49,
    "status": "delivered",
    "tracking_number": "..."
  }
}
```

Przy `returned_to_sender` payload zawiera też `return_tracking_number`.

### offers_prepared

Duży payload z tablicą `offers` (status available/unavailable + unavailability_reasons).

## Rola SDK

- `DevLancer\ShipX\Webhook\WebhookPayloadParser` — `parseJson` / `parseArray` → typed envelope
- `WebhookIpAllowlist::contains($ip)` — helper CIDR `91.216.25.0/24` (bez middleware)
- **Bez** HTTP servera, routingu, weryfikacji HMAC (InPost nie dokumentuje podpisu)

Aplikacja = endpoint + queue + idempotencja.
