<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Http;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/** PSR-18/PSR-17 dependency set used by ShipXClient and RequestExecutor. */
final class HttpClientDependencies
{
    public function __construct(
        public readonly ClientInterface $httpClient,
        public readonly RequestFactoryInterface $requestFactory,
        public readonly StreamFactoryInterface $streamFactory,
    ) {
    }
}
