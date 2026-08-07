<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** Successful HTTP body could not be mapped to the expected shape. */
final class ResponseMappingException extends SerializationException
{
    public function __construct(
        public readonly string $path,
        public readonly string $reason,
        ?\Throwable $previous = null,
    ) {
        parent::__construct(sprintf('Cannot map response at %s: %s', $path, $reason), 0, $previous);
    }
}
