<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Http;

use Psr\Http\Message\ResponseInterface;

/**
 * A typed API result together with transport metadata.
 *
 * @template T
 */
final class ApiResponse
{
    /** @param T $data */
    private function __construct(
        public readonly mixed $data,
        public readonly int $statusCode,
        public readonly ResponseHeaders $headers,
        public readonly ?string $requestId,
    ) {
    }

    /**
     * @template TValue
     *
     * @param TValue $data
     *
     * @return self<TValue>
     */
    public static function fromResponse(mixed $data, ResponseInterface $response): self
    {
        $requestId = $response->getHeaderLine('X-Request-ID');

        return new self(
            $data,
            $response->getStatusCode(),
            ResponseHeaders::fromResponse($response),
            $requestId === '' ? null : $requestId,
        );
    }
}
