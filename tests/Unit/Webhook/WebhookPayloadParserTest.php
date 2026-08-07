<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Webhook;

use DevLancer\ShipX\Exception\InvalidWebhookPayloadException;
use DevLancer\ShipX\Webhook\OffersPreparedPayload;
use DevLancer\ShipX\Webhook\ShipmentConfirmedPayload;
use DevLancer\ShipX\Webhook\ShipmentStatusChangedPayload;
use DevLancer\ShipX\Webhook\UnknownWebhookPayload;
use DevLancer\ShipX\Webhook\WebhookEvent;
use DevLancer\ShipX\Webhook\WebhookPayloadParser;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class WebhookPayloadParserTest extends TestCase
{
    private WebhookPayloadParser $parser;

    protected function setUp(): void
    {
        $this->parser = new WebhookPayloadParser();
    }

    #[Test]
    public function parsesShipmentConfirmed(): void
    {
        $envelope = $this->parser->parseJson($this->fixture('shipment_confirmed.json'));

        self::assertSame('2020-03-20 15:08:06 +0100', $envelope->eventTs->format('Y-m-d H:i:s O'));
        self::assertSame(WebhookEvent::SHIPMENT_CONFIRMED, $envelope->event->value);
        self::assertSame(1, $envelope->organizationId->value);
        self::assertInstanceOf(ShipmentConfirmedPayload::class, $envelope->payload);
        self::assertSame(49, $envelope->payload->shipmentId->value);
        self::assertSame('602677439331630337653846', $envelope->payload->trackingNumber->value);
    }

    #[Test]
    public function parsesShipmentStatusChanged(): void
    {
        $envelope = $this->parser->parseJson($this->fixture('shipment_status_changed.json'));

        self::assertInstanceOf(ShipmentStatusChangedPayload::class, $envelope->payload);
        self::assertSame('delivered', $envelope->payload->status->value);
        self::assertSame('602677439331630337653846', $envelope->payload->trackingNumber?->value);
        self::assertNull($envelope->payload->returnTrackingNumber);
    }

    #[Test]
    public function parsesShipmentStatusChangedWithReturnTrackingNumber(): void
    {
        $envelope = $this->parser->parseJson($this->fixture('shipment_status_changed_return.json'));

        self::assertInstanceOf(ShipmentStatusChangedPayload::class, $envelope->payload);
        self::assertSame('returned_to_sender', $envelope->payload->status->value);
        self::assertSame('602677439331630337653999', $envelope->payload->returnTrackingNumber?->value);
    }

    #[Test]
    public function parsesOffersPreparedBestEffort(): void
    {
        $envelope = $this->parser->parseJson($this->fixture('offers_prepared.json'));

        self::assertSame(WebhookEvent::OFFERS_PREPARED, $envelope->event->value);
        self::assertInstanceOf(OffersPreparedPayload::class, $envelope->payload);
        self::assertSame(49, $envelope->payload->shipmentId->value);
        self::assertCount(2, $envelope->payload->offers);
        self::assertSame(203, $envelope->payload->offers[0]->id->value);
        self::assertSame('available', $envelope->payload->offers[0]->status?->value);
        self::assertSame(['service_unavailable'], $envelope->payload->offers[1]->unavailabilityReasons);
    }

    #[Test]
    public function unknownEventYieldsUnknownPayload(): void
    {
        $envelope = $this->parser->parseJson($this->fixture('unknown_event.json'));

        self::assertFalse($envelope->event->isKnown());
        self::assertInstanceOf(UnknownWebhookPayload::class, $envelope->payload);
        self::assertSame(49, $envelope->payload->toArray()['shipment_id']);
        self::assertSame('future event', $envelope->payload->toArray()['note']);
    }

    #[Test]
    public function rejectsInvalidJson(): void
    {
        $this->expectException(InvalidWebhookPayloadException::class);
        $this->parser->parseJson('{not-json');
    }

    #[Test]
    public function rejectsKnownEventMissingRequiredFields(): void
    {
        $this->expectException(InvalidWebhookPayloadException::class);
        $this->parser->parseArray([
            'event_ts' => '2020-03-20 15:08:06 +0100',
            'event' => 'shipment_confirmed',
            'organization_id' => 1,
            'payload' => [
                'shipment_id' => 49,
            ],
        ]);
    }

    #[Test]
    public function rejectsInvalidEventTsWithWebhookWording(): void
    {
        try {
            $this->parser->parseArray([
                'event_ts' => '2020-03-20T15:08:06+01:00',
                'event' => 'shipment_confirmed',
                'organization_id' => 1,
                'payload' => [
                    'shipment_id' => 49,
                    'tracking_number' => '602677439331630337653846',
                ],
            ]);
            self::fail('Expected InvalidWebhookPayloadException');
        } catch (InvalidWebhookPayloadException $exception) {
            self::assertStringContainsString('Invalid webhook at $.event_ts', $exception->getMessage());
            self::assertStringNotContainsString('Cannot map response', $exception->getMessage());
        }
    }

    private function fixture(string $name): string
    {
        $path = dirname(__DIR__, 2) . '/Fixture/Webhook/' . $name;
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Unable to read fixture ' . $path);
        }

        return $contents;
    }
}
