<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Http\Body;

use DevLancer\ShipX\Exception\SerializationException;
use JsonException;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/** Encodes request payloads as JSON streams. */
final class JsonRequestBodyEncoder
{
    public function __construct(private readonly StreamFactoryInterface $streamFactory)
    {
    }

    public function encode(mixed $value): StreamInterface
    {
        try {
            $json = json_encode($value, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new SerializationException('Unable to encode the request body as JSON.', 0, $exception);
        }

        return $this->streamFactory->createStream($json);
    }
}
