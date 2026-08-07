<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

/**
 * Opaque payload for unknown webhook event types.
 *
 * @phpstan-type PayloadArray array<string, mixed>
 */
final class UnknownWebhookPayload implements WebhookPayloadInterface
{
    /** @param PayloadArray $data */
    public function __construct(
        private readonly array $data,
    ) {
    }

    /** @return PayloadArray */
    public function toArray(): array
    {
        return $this->data;
    }
}
