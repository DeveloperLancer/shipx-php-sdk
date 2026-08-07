<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** `access_forbidden`, `token_invalid`, or HTTP 403. */
final class AuthorizationException extends ApiException
{
}
