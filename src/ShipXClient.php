<?php

declare(strict_types=1);

namespace DevLancer\ShipX;

use DevLancer\ShipX\Auth\TokenProviderInterface;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Exception\ConfigurationException;
use DevLancer\ShipX\Http\HttpClientDependencies;
use DevLancer\ShipX\Http\RequestExecutor;
use DevLancer\ShipX\Http\SymfonyHttpClientFactory;
use DevLancer\ShipX\Resource\BatchesResource;
use DevLancer\ShipX\Resource\DispatchOrdersResource;
use DevLancer\ShipX\Resource\LabelsResource;
use DevLancer\ShipX\Resource\MpksResource;
use DevLancer\ShipX\Resource\OrganizationsResource;
use DevLancer\ShipX\Resource\PointsResource;
use DevLancer\ShipX\Resource\ReportsResource;
use DevLancer\ShipX\Resource\ServicesResource;
use DevLancer\ShipX\Resource\ShipmentsResource;
use DevLancer\ShipX\Resource\StatusesResource;
use DevLancer\ShipX\Resource\TrackingResource;

/** Public immutable entry point for the ShipX SDK. */
final class ShipXClient
{
    private readonly RequestExecutor $publicExecutor;
    private readonly ?RequestExecutor $authedExecutor;

    private function __construct(
        Environment $environment,
        HttpClientDependencies $http,
        ?TokenProviderInterface $tokenProvider,
    ) {
        $this->publicExecutor = new RequestExecutor(
            $environment,
            $http->httpClient,
            $http->requestFactory,
            $http->streamFactory,
            null,
        );
        $this->authedExecutor = $tokenProvider === null
            ? null
            : new RequestExecutor(
                $environment,
                $http->httpClient,
                $http->requestFactory,
                $http->streamFactory,
                $tokenProvider,
            );
    }

    public static function create(
        TokenProviderInterface $tokenProvider,
        ?Environment $environment = null,
        float $timeout = 30.0,
    ): self {
        return self::withHttp(
            $environment ?? Environment::production(),
            $tokenProvider,
            SymfonyHttpClientFactory::create($timeout),
        );
    }

    public static function createPublic(
        ?Environment $environment = null,
        float $timeout = 30.0,
    ): self {
        return self::withHttpPublic(
            $environment ?? Environment::production(),
            SymfonyHttpClientFactory::create($timeout),
        );
    }

    /** Authenticated client with explicit HTTP dependencies (tests / DI). */
    public static function withHttp(
        Environment $environment,
        TokenProviderInterface $tokenProvider,
        HttpClientDependencies $http,
    ): self {
        return new self($environment, $http, $tokenProvider);
    }

    /** Tokenless client with explicit HTTP dependencies (tests / DI). */
    public static function withHttpPublic(
        Environment $environment,
        HttpClientDependencies $http,
    ): self {
        return new self($environment, $http, null);
    }

    public function isAuthenticated(): bool
    {
        return $this->authedExecutor !== null;
    }

    public function organizations(): OrganizationsResource
    {
        return new OrganizationsResource($this->requireAuthedExecutor());
    }

    public function shipments(): ShipmentsResource
    {
        return new ShipmentsResource($this->requireAuthedExecutor());
    }

    public function labels(): LabelsResource
    {
        return new LabelsResource($this->requireAuthedExecutor());
    }

    public function points(): PointsResource
    {
        return new PointsResource($this->requireAuthedExecutor());
    }

    public function dispatchOrders(): DispatchOrdersResource
    {
        return new DispatchOrdersResource($this->requireAuthedExecutor());
    }

    public function batches(): BatchesResource
    {
        return new BatchesResource($this->requireAuthedExecutor());
    }

    public function mpks(): MpksResource
    {
        return new MpksResource($this->requireAuthedExecutor());
    }

    public function reports(): ReportsResource
    {
        return new ReportsResource($this->requireAuthedExecutor());
    }

    public function tracking(): TrackingResource
    {
        return new TrackingResource($this->publicExecutor());
    }

    public function statuses(): StatusesResource
    {
        return new StatusesResource($this->publicExecutor());
    }

    public function services(): ServicesResource
    {
        return new ServicesResource($this->publicExecutor());
    }

    /** @internal Used by authenticated resource classes. */
    public function executor(): RequestExecutor
    {
        return $this->requireAuthedExecutor();
    }

    /** @internal Used by public resource classes. */
    public function publicExecutor(): RequestExecutor
    {
        return $this->publicExecutor;
    }

    private function requireAuthedExecutor(): RequestExecutor
    {
        if ($this->authedExecutor === null) {
            throw new ConfigurationException(
                'ShipXClient was created without a token (createPublic). Use ShipXClient::create(...) for authenticated resources.',
            );
        }

        return $this->authedExecutor;
    }
}
