<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Http;

use DevLancer\ShipX\Auth\TokenProviderInterface;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Exception\InvalidTransportRequestException;
use DevLancer\ShipX\Exception\NetworkTransportException;
use DevLancer\ShipX\Exception\TransportException;
use DevLancer\ShipX\Http\Body\JsonRequestBodyEncoder;
use DevLancer\ShipX\Internal\QueryString;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\SdkVersion;
use DevLancer\ShipX\Serialization\RequestNormalizer;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/** @internal Executes absolute PSR-18 requests without transport-specific options. */
final class RequestExecutor
{
    public function __construct(
        private readonly Environment $environment,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly ?TokenProviderInterface $tokenProvider = null,
    ) {
    }

    /**
     * @param array<string, scalar|list<scalar>|null> $query
     * @param array<string, string|list<string>>       $headers
     */
    public function execute(
        string $method,
        string $path,
        array $query = [],
        array $headers = [],
        ?StreamInterface $body = null,
    ): ResponseInterface {
        $request = $this->requestFactory->createRequest($method, $this->buildUri($path, $query));
        if (!$this->hasHeader($headers, 'Accept')) {
            $request = $request->withHeader('Accept', 'application/json');
        }
        if (!$this->hasHeader($headers, 'X-User-Agent')) {
            $request = $request->withHeader('X-User-Agent', 'shipx-php-sdk');
        }
        if (!$this->hasHeader($headers, 'X-User-Agent-Version')) {
            $request = $request->withHeader('X-User-Agent-Version', SdkVersion::VERSION);
        }
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($this->tokenProvider !== null) {
            $request = $request->withHeader(
                'Authorization',
                'Bearer ' . $this->tokenProvider->getAccessToken()->value,
            );
        }
        if ($body !== null) {
            $request = $request->withBody($body);
        }
        try {
            return $this->httpClient->sendRequest($request);
        } catch (NetworkExceptionInterface) {
            throw new NetworkTransportException('The HTTP request failed before a usable response was received.');
        } catch (RequestExceptionInterface) {
            throw new InvalidTransportRequestException('The HTTP client rejected the SDK request.');
        } catch (ClientExceptionInterface) {
            throw new TransportException('The HTTP client could not complete the SDK request.');
        }
    }

    /**
     * @param array<string, scalar|list<scalar>|null> $query
     * @param array<string, string|list<string>>       $headers
     */
    public function executeJson(
        string $method,
        string $path,
        mixed $payload,
        array $query = [],
        array $headers = [],
    ): ResponseInterface {
        if (!$this->hasHeader($headers, 'Content-Type')) {
            $headers['Content-Type'] = 'application/json';
        }

        return $this->execute(
            $method,
            $path,
            $query,
            $headers,
            (new JsonRequestBodyEncoder($this->streamFactory))->encode($payload),
        );
    }

    /**
     * @param array<string, scalar|list<scalar>|null> $query
     * @param array<string, string|list<string>>       $headers
     */
    public function executeDto(
        string $method,
        string $path,
        RequestDtoInterface $request,
        array $query = [],
        array $headers = [],
    ): ResponseInterface {
        return $this->executeJson(
            $method,
            $path,
            (new RequestNormalizer())->normalize($request),
            $query,
            $headers,
        );
    }

    /** @param array<string, scalar|list<scalar>|null> $query */
    private function buildUri(string $path, array $query): string
    {
        if (str_contains($path, '?') || str_contains($path, '#') || str_starts_with($path, '//')) {
            throw new ConfigurationException('A request path must not contain a host, query string or fragment.');
        }

        $uri = $this->environment->apiBaseUrl;
        if ($path !== '' && $path !== '/') {
            $uri .= '/' . ltrim($path, '/');
        }

        $filtered = [];
        foreach ($query as $key => $value) {
            if ($value !== null) {
                $filtered[$key] = $value;
            }
        }

        $queryString = QueryString::build($filtered);

        return $queryString === '' ? $uri : $uri . '?' . $queryString;
    }

    /** @param array<string, string|list<string>> $headers */
    private function hasHeader(array $headers, string $name): bool
    {
        foreach (array_keys($headers) as $headerName) {
            if (strcasecmp($headerName, $name) === 0) {
                return true;
            }
        }

        return false;
    }
}
