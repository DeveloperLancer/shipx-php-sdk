<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

use DateTimeImmutable;
use DevLancer\ShipX\ValueObject\OrganizationId;

/** Top-level ShipX webhook envelope. */
final class WebhookEnvelope
{
    public function __construct(
        public readonly DateTimeImmutable $eventTs,
        public readonly WebhookEvent $event,
        public readonly OrganizationId $organizationId,
        public readonly WebhookPayloadInterface $payload,
    ) {
    }
}
