<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Unit\Serialization;

use DevLancer\ShipX\Exception\ApiException;
use DevLancer\ShipX\Exception\AuthenticationException;
use DevLancer\ShipX\Exception\AuthorizationException;
use DevLancer\ShipX\Exception\BadRequestException;
use DevLancer\ShipX\Exception\InvalidActionException;
use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\Exception\ServerException;
use DevLancer\ShipX\Exception\ValidationException;
use DevLancer\ShipX\Serialization\ApiExceptionFactory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class ApiExceptionFactoryTest extends TestCase
{
    private ApiExceptionFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new ApiExceptionFactory();
    }

    public function testMapsValidationFailed(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/validation_failed.json');
        self::assertNotFalse($body);
        $exception = $this->factory->fromResponse(new Response(400, [], $body), 'createOrganizationShipmentV1');

        self::assertInstanceOf(ValidationException::class, $exception);
        self::assertSame('validation_failed', $exception->error);
        self::assertSame('Validation failed', $exception->getMessage());
        self::assertSame('createOrganizationShipmentV1', $exception->operationId);
        self::assertCount(2, $exception->details);
        self::assertSame('receiver.email', $exception->details[0]->field);
        self::assertSame(['invalid'], $exception->details[0]->codes);
    }

    public function testMapsResourceNotFound(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/resource_not_found.json');
        self::assertNotFalse($body);
        $exception = $this->factory->fromResponse(new Response(404, [], $body), 'getShipmentByIdV1');

        self::assertInstanceOf(NotFoundException::class, $exception);
        self::assertSame('resource_not_found', $exception->error);
    }

    public function testMapsAccessForbidden(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/access_forbidden.json');
        self::assertNotFalse($body);
        $exception = $this->factory->fromResponse(new Response(403, [], $body), 'getOrganizationByIdV1');

        self::assertInstanceOf(AuthorizationException::class, $exception);
        self::assertSame('access_forbidden', $exception->error);
    }

    public function testMapsInvalidAction(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/invalid_action.json');
        self::assertNotFalse($body);
        $exception = $this->factory->fromResponse(new Response(400, [], $body), 'getShipmentLabelV1');

        self::assertInstanceOf(InvalidActionException::class, $exception);
        self::assertSame('invalid_action', $exception->error);
    }

    public function testMapsInvalidParameter(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/invalid_parameter.json');
        self::assertNotFalse($body);
        $exception = $this->factory->fromResponse(new Response(400, [], $body), 'getOrganizationsV1');

        self::assertInstanceOf(BadRequestException::class, $exception);
        self::assertSame('invalid_parameter', $exception->error);
    }

    public function testMapsTokenInvalid(): void
    {
        $body = file_get_contents(dirname(__DIR__, 2) . '/Fixture/Error/token_invalid.json');
        self::assertNotFalse($body);
        $exception = $this->factory->fromResponse(new Response(403, [], $body), 'getOrganizationsV1');

        self::assertInstanceOf(AuthorizationException::class, $exception);
        self::assertSame('token_invalid', $exception->error);
    }

    public function testMapsBareUnauthorizedStatus(): void
    {
        $exception = $this->factory->fromResponse(
            new Response(401, [], '{"description":"Unauthorized"}'),
            'getOrganizationsV1',
        );

        self::assertInstanceOf(AuthenticationException::class, $exception);
        self::assertSame(401, $exception->statusCode);
    }

    public function testMapsBareBadRequestStatus(): void
    {
        $exception = $this->factory->fromResponse(
            new Response(400, [], '{"description":"Bad request"}'),
            'getOrganizationsV1',
        );

        self::assertInstanceOf(BadRequestException::class, $exception);
        self::assertSame(400, $exception->statusCode);
    }

    public function testFallsBackToApiExceptionForUnmappedStatus(): void
    {
        $exception = $this->factory->fromResponse(
            new Response(418, [], '{"description":"I am a teapot"}'),
            'getOrganizationsV1',
        );

        self::assertSame(ApiException::class, $exception::class);
        self::assertSame(418, $exception->statusCode);
    }

    public function testFallsBackToServerExceptionFor5xx(): void
    {
        $exception = $this->factory->fromResponse(
            new Response(503, [], '{"description":"Unavailable"}'),
            'getOrganizationsV1',
        );

        self::assertInstanceOf(ServerException::class, $exception);
        self::assertSame('Unavailable', $exception->getMessage());
    }

    public function testInvalidBodyKeepsRedactedExcerpt(): void
    {
        $exception = $this->factory->fromResponse(
            new Response(500, [], 'Bearer secret-token not-json'),
            'getOrganizationsV1',
        );

        self::assertInstanceOf(ServerException::class, $exception);
        self::assertNotNull($exception->invalidBodyExcerpt);
        self::assertStringContainsString('Bearer [redacted]', $exception->invalidBodyExcerpt);
        self::assertStringNotContainsString('secret-token', $exception->invalidBodyExcerpt);
    }
}
