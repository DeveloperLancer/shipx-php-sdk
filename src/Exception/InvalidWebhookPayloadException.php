<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** Raised when a webhook JSON/body cannot be parsed into a known typed payload. */
final class InvalidWebhookPayloadException extends ShipXException
{
}
