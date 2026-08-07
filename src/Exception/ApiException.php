<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** Non-successful HTTP response returned by the ShipX API. */
class ApiException extends ShipXException
{
    /**
     * @param list<ErrorDetail>           $details
     * @param array<string, list<string>> $safeHeaders
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly ?string $error,
        string $message,
        public readonly array $details,
        public readonly array $safeHeaders,
        public readonly ?string $requestId,
        public readonly string $operationId,
        public readonly ?string $invalidBodyExcerpt = null,
    ) {
        parent::__construct($message);
    }
}
