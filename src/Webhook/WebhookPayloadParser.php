<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\InvalidWebhookPayloadException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Internal\CommonResponseHydrator;
use DevLancer\ShipX\Internal\DateTimeParser;
use DevLancer\ShipX\Internal\ShipmentResponseHydrator;
use DevLancer\ShipX\Model\Shipment\Offer;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\ValueObject\OrganizationId;
use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use JsonException;

/**
 * Parses ShipX webhook JSON bodies into typed envelopes.
 *
 * Does not perform HTTP I/O, signature checks, or IP filtering.
 */
final class WebhookPayloadParser
{
    public function parseJson(string $json): WebhookEnvelope
    {
        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidWebhookPayloadException('Webhook body is not valid JSON.', 0, $exception);
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new InvalidWebhookPayloadException('Webhook body must be a JSON object.');
        }

        /** @var array<string, mixed> $decoded */
        return $this->parseArray($decoded);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function parseArray(array $data): WebhookEnvelope
    {
        try {
            $eventTsRaw = CommonResponseHydrator::nullableString($data, 'event_ts', '$');
            if ($eventTsRaw === null || $eventTsRaw === '') {
                throw new ResponseMappingException('$.event_ts', 'required non-empty string is missing or invalid');
            }
            $eventTs = DateTimeParser::parseWebhookTs($eventTsRaw, '$.event_ts');

            $eventRaw = CommonResponseHydrator::nullableString($data, 'event', '$');
            if ($eventRaw === null || $eventRaw === '') {
                throw new ResponseMappingException('$.event', 'required non-empty string is missing or invalid');
            }
            $event = WebhookEvent::fromString($eventRaw);

            $organizationId = OrganizationId::fromInt(
                CommonResponseHydrator::requiredInt($data, 'organization_id', '$'),
            );

            if (!array_key_exists('payload', $data) || !is_array($data['payload']) || array_is_list($data['payload'])) {
                throw new ResponseMappingException('$.payload', 'required object is missing or invalid');
            }
            /** @var array<string, mixed> $payloadData */
            $payloadData = $data['payload'];

            $payload = $this->mapPayload($event, $payloadData);

            return new WebhookEnvelope($eventTs, $event, $organizationId, $payload);
        } catch (ResponseMappingException $exception) {
            throw new InvalidWebhookPayloadException(
                sprintf('Invalid webhook at %s: %s', $exception->path, $exception->reason),
                0,
                $exception,
            );
        } catch (InvalidRequestException $exception) {
            throw new InvalidWebhookPayloadException($exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapPayload(WebhookEvent $event, array $payload): WebhookPayloadInterface
    {
        if (!$event->isKnown()) {
            return new UnknownWebhookPayload($payload);
        }

        return match ($event->value) {
            WebhookEvent::SHIPMENT_CONFIRMED => $this->shipmentConfirmed($payload),
            WebhookEvent::SHIPMENT_STATUS_CHANGED => $this->shipmentStatusChanged($payload),
            WebhookEvent::OFFERS_PREPARED => $this->offersPrepared($payload),
            default => new UnknownWebhookPayload($payload),
        };
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function shipmentConfirmed(array $payload): ShipmentConfirmedPayload
    {
        return new ShipmentConfirmedPayload(
            shipmentId: $this->requiredShipmentId($payload, '$.payload'),
            trackingNumber: $this->requiredTrackingNumber($payload, 'tracking_number', '$.payload'),
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function shipmentStatusChanged(array $payload): ShipmentStatusChangedPayload
    {
        $statusRaw = CommonResponseHydrator::nullableString($payload, 'status', '$.payload');
        if ($statusRaw === null || $statusRaw === '') {
            throw new ResponseMappingException('$.payload.status', 'required non-empty string is missing or invalid');
        }

        return new ShipmentStatusChangedPayload(
            shipmentId: $this->requiredShipmentId($payload, '$.payload'),
            status: ShipmentStatus::fromString($statusRaw),
            trackingNumber: $this->nullableTrackingNumber($payload, 'tracking_number', '$.payload'),
            returnTrackingNumber: $this->nullableTrackingNumber($payload, 'return_tracking_number', '$.payload'),
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function offersPrepared(array $payload): OffersPreparedPayload
    {
        return new OffersPreparedPayload(
            shipmentId: $this->requiredShipmentId($payload, '$.payload'),
            offers: $this->offerList($payload, '$.payload'),
        );
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return list<Offer>
     */
    private function offerList(array $payload, string $path): array
    {
        if (!array_key_exists('offers', $payload) || $payload['offers'] === null) {
            return [];
        }
        if (!is_array($payload['offers']) || !array_is_list($payload['offers'])) {
            throw new ResponseMappingException($path . '.offers', 'must be an array or null');
        }

        $offers = [];
        foreach ($payload['offers'] as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                continue;
            }
            /** @var array<string, mixed> $item */
            try {
                $offer = ShipmentResponseHydrator::offer($item, $path . '.offers[' . $index . ']');
            } catch (ResponseMappingException) {
                continue;
            }
            if ($offer !== null) {
                $offers[] = $offer;
            }
        }

        return $offers;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requiredShipmentId(array $payload, string $path): ShipmentId
    {
        $id = CommonResponseHydrator::requiredInt($payload, 'shipment_id', $path);

        try {
            return ShipmentId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.shipment_id', $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requiredTrackingNumber(array $payload, string $field, string $path): TrackingNumber
    {
        $value = CommonResponseHydrator::nullableString($payload, $field, $path);
        if ($value === null || $value === '') {
            throw new ResponseMappingException($path . '.' . $field, 'required non-empty string is missing or invalid');
        }

        try {
            return TrackingNumber::fromString($value);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.' . $field, $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function nullableTrackingNumber(array $payload, string $field, string $path): ?TrackingNumber
    {
        $value = CommonResponseHydrator::nullableString($payload, $field, $path);
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return TrackingNumber::fromString($value);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.' . $field, $exception->getMessage(), previous: $exception);
        }
    }
}
